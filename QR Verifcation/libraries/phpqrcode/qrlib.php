<?php
/**
 * Pure PHP QR Code Generator Library
 * Self-contained, zero-dependency, works with or without GD extension.
 * Supports Vector SVG, PNG output, and Data URI for embedding.
 */

class QRMode {
    const MODE_NUMBER    = 1;
    const MODE_ALPHA_NUM = 2;
    const MODE_8BIT_BYTE = 4;
    const MODE_KANJI     = 8;
}

class QRErrorCorrectLevel {
    const L = 1;
    const M = 0;
    const Q = 3;
    const H = 2;
}

class QRMaskPattern {
    const PATTERN000 = 0;
    const PATTERN001 = 1;
    const PATTERN010 = 2;
    const PATTERN011 = 3;
    const PATTERN100 = 4;
    const PATTERN101 = 5;
    const PATTERN110 = 6;
    const PATTERN111 = 7;
}

class QRMath {
    private static array $EXP_TABLE = [];
    private static array $LOG_TABLE = [];
    private static bool $initialized = false;

    private static function init(): void {
        if (self::$initialized) return;
        self::$EXP_TABLE = array_fill(0, 256, 0);
        self::$LOG_TABLE = array_fill(0, 256, 0);

        for ($i = 0; $i < 8; $i++) {
            self::$EXP_TABLE[$i] = 1 << $i;
        }
        for ($i = 8; $i < 256; $i++) {
            self::$EXP_TABLE[$i] = self::$EXP_TABLE[$i - 4]
                ^ self::$EXP_TABLE[$i - 5]
                ^ self::$EXP_TABLE[$i - 6]
                ^ self::$EXP_TABLE[$i - 8];
        }
        for ($i = 0; $i < 255; $i++) {
            self::$LOG_TABLE[self::$EXP_TABLE[$i]] = $i;
        }
        self::$initialized = true;
    }

    public static function glog(int $n): int {
        self::init();
        if ($n < 1) {
            throw new Exception("glog(" . $n . ")");
        }
        return self::$LOG_TABLE[$n];
    }

    public static function gexp(int $n): int {
        self::init();
        while ($n < 0) {
            $n += 255;
        }
        while ($n >= 256) {
            $n -= 255;
        }
        return self::$EXP_TABLE[$n];
    }
}

class QRPolynomial {
    private array $num;

    public function __construct(array $num, int $shift = 0) {
        $offset = 0;
        $len = count($num);
        while ($offset < $len && $num[$offset] === 0) {
            $offset++;
        }
        $this->num = array_fill(0, $len - $offset + $shift, 0);
        for ($i = 0; $i < $len - $offset; $i++) {
            $this->num[$i] = $num[$i + $offset];
        }
    }

    public function get(int $index): int {
        return $this->num[$index] ?? 0;
    }

    public function getLength(): int {
        return count($this->num);
    }

    public function multiply(QRPolynomial $e): QRPolynomial {
        $num = array_fill(0, $this->getLength() + $e->getLength() - 1, 0);
        for ($i = 0; $i < $this->getLength(); $i++) {
            for ($j = 0; $j < $e->getLength(); $j++) {
                $num[$i + $j] ^= QRMath::gexp(QRMath::glog($this->get($i)) + QRMath::glog($e->get($j)));
            }
        }
        return new QRPolynomial($num, 0);
    }

    public function mod(QRPolynomial $e): QRPolynomial {
        if ($this->getLength() - $e->getLength() < 0) {
            return $this;
        }
        $ratio = QRMath::glog($this->get(0)) - QRMath::glog($e->get(0));
        $num = $this->num;
        for ($i = 0; $i < $e->getLength(); $i++) {
            $num[$i] ^= QRMath::gexp(QRMath::glog($e->get($i)) + $ratio);
        }
        return (new QRPolynomial($num, 0))->mod($e);
    }
}

class QRRSBlock {
    public int $totalCount;
    public int $dataCount;

    public function __construct(int $totalCount, int $dataCount) {
        $this->totalCount = $totalCount;
        $this->dataCount  = $dataCount;
    }

    private static array $RS_BLOCK_TABLE = [
        // 1
        [1, 26, 19], [1, 26, 16], [1, 26, 13], [1, 26, 9],
        // 2
        [1, 44, 34], [1, 44, 28], [1, 44, 22], [1, 44, 16],
        // 3
        [1, 70, 55], [1, 70, 44], [2, 35, 17], [2, 35, 13],
        // 4
        [1, 100, 80], [2, 50, 32], [2, 50, 24], [4, 25, 9],
        // 5
        [1, 134, 108], [2, 67, 43], [2, 33, 15, 2, 34, 16], [2, 33, 11, 2, 34, 12],
        // 6
        [2, 86, 68], [4, 43, 27], [4, 43, 19], [4, 43, 15],
        // 7
        [2, 98, 78], [4, 49, 31], [2, 32, 14, 4, 33, 15], [4, 39, 13, 1, 40, 14],
        // 8
        [2, 121, 97], [2, 60, 38, 2, 61, 39], [4, 40, 18, 2, 41, 19], [4, 40, 14, 2, 41, 15],
        // 9
        [2, 146, 116], [3, 58, 36, 2, 59, 37], [4, 36, 16, 4, 37, 17], [4, 36, 12, 4, 37, 13],
        // 10
        [2, 86, 68, 2, 87, 69], [4, 69, 43, 1, 70, 44], [6, 43, 19, 2, 44, 20], [6, 43, 15, 2, 44, 16]
    ];

    public static function getRSBlocks(int $typeNumber, int $errorCorrectLevel): array {
        $rsBlock = self::getRsBlockTable($typeNumber, $errorCorrectLevel);
        if (!$rsBlock) {
            throw new Exception("bad rs block @ typeNumber:" . $typeNumber . "/errorCorrectLevel:" . $errorCorrectLevel);
        }
        $length = count($rsBlock) / 3;
        $list = [];
        for ($i = 0; $i < $length; $i++) {
            $count = $rsBlock[$i * 3 + 0];
            $totalCount = $rsBlock[$i * 3 + 1];
            $dataCount  = $rsBlock[$i * 3 + 2];
            for ($j = 0; $j < $count; $j++) {
                $list[] = new QRRSBlock($totalCount, $dataCount);
            }
        }
        return $list;
    }

    private static function getRsBlockTable(int $typeNumber, int $errorCorrectLevel): ?array {
        $idx = ($typeNumber - 1) * 4;
        switch ($errorCorrectLevel) {
            case QRErrorCorrectLevel::L: return self::$RS_BLOCK_TABLE[$idx + 0] ?? null;
            case QRErrorCorrectLevel::M: return self::$RS_BLOCK_TABLE[$idx + 1] ?? null;
            case QRErrorCorrectLevel::Q: return self::$RS_BLOCK_TABLE[$idx + 2] ?? null;
            case QRErrorCorrectLevel::H: return self::$RS_BLOCK_TABLE[$idx + 3] ?? null;
            default: return null;
        }
    }
}

class QRUtil {
    public const PATTERN_POSITION_TABLE = [
        [],
        [6, 18],
        [6, 22],
        [6, 26],
        [6, 30],
        [6, 34],
        [6, 22, 38],
        [6, 24, 42],
        [6, 26, 46],
        [6, 28, 50]
    ];

    public const G15 = (1 << 10) | (1 << 8) | (1 << 5) | (1 << 4) | (1 << 2) | (1 << 1) | (1 << 0);
    public const G18 = (1 << 12) | (1 << 11) | (1 << 10) | (1 << 9) | (1 << 8) | (1 << 5) | (1 << 2) | (1 << 0);
    public const G15_MASK = (1 << 14) | (1 << 12) | (1 << 10) | (1 << 4) | (1 << 1);

    public static function getBCHTypeInfo(int $data): int {
        $d = $data << 10;
        while (self::getBCHDigit($d) - self::getBCHDigit(self::G15) >= 0) {
            $d ^= (self::G15 << (self::getBCHDigit($d) - self::getBCHDigit(self::G15)));
        }
        return (($data << 10) | $d) ^ self::G15_MASK;
    }

    public static function getBCHTypeNumber(int $data): int {
        $d = $data << 12;
        while (self::getBCHDigit($d) - self::getBCHDigit(self::G18) >= 0) {
            $d ^= (self::G18 << (self::getBCHDigit($d) - self::getBCHDigit(self::G18)));
        }
        return ($data << 12) | $d;
    }

    public static function getBCHDigit(int $data): int {
        $digit = 0;
        while ($data !== 0) {
            $digit++;
            $data = ($data >> 1) & 0x7FFFFFFF;
        }
        return $digit;
    }

    public static function getPatternPosition(int $typeNumber): array {
        return self::PATTERN_POSITION_TABLE[$typeNumber - 1] ?? [];
    }

    public static function getMask(int $maskPattern, int $i, int $j): bool {
        switch ($maskPattern) {
            case QRMaskPattern::PATTERN000: return ($i + $j) % 2 === 0;
            case QRMaskPattern::PATTERN001: return $i % 2 === 0;
            case QRMaskPattern::PATTERN010: return $j % 3 === 0;
            case QRMaskPattern::PATTERN011: return ($i + $j) % 3 === 0;
            case QRMaskPattern::PATTERN100: return (intdiv($i, 2) + intdiv($j, 3)) % 2 === 0;
            case QRMaskPattern::PATTERN101: return ($i * $j) % 2 + ($i * $j) % 3 === 0;
            case QRMaskPattern::PATTERN110: return ((($i * $j) % 2) + (($i * $j) % 3)) % 2 === 0;
            case QRMaskPattern::PATTERN111: return ((($i * $j) % 3) + ((int)($i + $j) % 2)) % 2 === 0;
            default: throw new Exception("bad maskPattern:" . $maskPattern);
        }
    }

    public static function getErrorCorrectPolynomial(int $errorCorrectLength): QRPolynomial {
        $a = new QRPolynomial([1], 0);
        for ($i = 0; $i < $errorCorrectLength; $i++) {
            $a = $a->multiply(new QRPolynomial([1, QRMath::gexp($i)], 0));
        }
        return $a;
    }

    public static function getLengthInBits(int $mode, int $type): int {
        if (1 <= $type && $type < 10) {
            switch ($mode) {
                case QRMode::MODE_NUMBER:    return 10;
                case QRMode::MODE_ALPHA_NUM: return 9;
                case QRMode::MODE_8BIT_BYTE: return 8;
                case QRMode::MODE_KANJI:     return 8;
                default: throw new Exception("bad mode:" . $mode);
            }
        }
        return 8;
    }

    public static function getLostPoint(QRCode $qrCode): int {
        $moduleCount = $qrCode->getModuleCount();
        $lostPoint = 0;

        // Level 1
        for ($row = 0; $row < $moduleCount; $row++) {
            for ($col = 0; $col < $moduleCount; $col++) {
                $sameCount = 0;
                $dark = $qrCode->isDark($row, $col);
                for ($r = -1; $r <= 1; $r++) {
                    if ($row + $r < 0 || $moduleCount <= $row + $r) continue;
                    for ($c = -1; $c <= 1; $c++) {
                        if ($col + $c < 0 || $moduleCount <= $col + $c) continue;
                        if ($r === 0 && $c === 0) continue;
                        if ($dark === $qrCode->isDark($row + $r, $col + $c)) {
                            $sameCount++;
                        }
                    }
                }
                if ($sameCount > 5) {
                    $lostPoint += (3 + $sameCount - 5);
                }
            }
        }

        // Level 2
        for ($row = 0; $row < $moduleCount - 1; $row++) {
            for ($col = 0; $col < $moduleCount - 1; $col++) {
                $count = 0;
                if ($qrCode->isDark($row, $col)) $count++;
                if ($qrCode->isDark($row + 1, $col)) $count++;
                if ($qrCode->isDark($row, $col + 1)) $count++;
                if ($qrCode->isDark($row + 1, $col + 1)) $count++;
                if ($count === 0 || $count === 4) {
                    $lostPoint += 3;
                }
            }
        }

        return $lostPoint;
    }
}

class QR8bitByte {
    public int $mode;
    public string $data;

    public function __construct(string $data) {
        $this->mode = QRMode::MODE_8BIT_BYTE;
        $this->data = $data;
    }

    public function getLength(): int {
        return strlen($this->data);
    }

    public function write(QRBitBuffer $buffer): void {
        $len = strlen($this->data);
        for ($i = 0; $i < $len; $i++) {
            $buffer->put(ord($this->data[$i]), 8);
        }
    }
}

class QRBitBuffer {
    public array $buffer = [];
    public int $length = 0;

    public function get(int $index): bool {
        $bufIndex = intdiv($index, 8);
        return ((($this->buffer[$bufIndex] ?? 0) >> (7 - ($index % 8))) & 1) === 1;
    }

    public function put(int $num, int $length): void {
        for ($i = 0; $i < $length; $i++) {
            $this->putBit(((($num >> ($length - $i - 1)) & 1) === 1));
        }
    }

    public function getLengthInBits(): int {
        return $this->length;
    }

    public function putBit(bool $bit): void {
        $bufIndex = intdiv($this->length, 8);
        if (count($this->buffer) <= $bufIndex) {
            $this->buffer[] = 0;
        }
        if ($bit) {
            $this->buffer[$bufIndex] |= (0x80 >> ($this->length % 8));
        }
        $this->length++;
    }
}

class QRCode {
    public int $typeNumber;
    public int $errorCorrectLevel;
    public ?array $modules = null;
    public int $moduleCount = 0;
    public array $qrDataList = [];

    public function __construct(int $typeNumber = 4, int $errorCorrectLevel = QRErrorCorrectLevel::M) {
        $this->typeNumber = $typeNumber;
        $this->errorCorrectLevel = $errorCorrectLevel;
    }

    public function addData(string $data): void {
        $this->qrDataList[] = new QR8bitByte($data);
    }

    public function isDark(int $row, int $col): bool {
        if ($row < 0 || $this->moduleCount <= $row || $col < 0 || $this->moduleCount <= $col) {
            return false;
        }
        return $this->modules[$row][$col] ?? false;
    }

    public function getModuleCount(): int {
        return $this->moduleCount;
    }

    public function make(): void {
        // Auto-select type number if needed
        if ($this->typeNumber < 1) {
            $this->typeNumber = 1;
        }

        // Search minimum type number that fits data
        while ($this->typeNumber <= 10) {
            try {
                $testBuffer = new QRBitBuffer();
                foreach ($this->qrDataList as $data) {
                    $testBuffer->put($data->mode, 4);
                    $testBuffer->put($data->getLength(), QRUtil::getLengthInBits($data->mode, $this->typeNumber));
                    $data->write($testBuffer);
                }
                $rsBlocks = QRRSBlock::getRSBlocks($this->typeNumber, $this->errorCorrectLevel);
                $totalDataCount = 0;
                foreach ($rsBlocks as $b) {
                    $totalDataCount += $b->dataCount;
                }
                if ($testBuffer->getLengthInBits() <= $totalDataCount * 8) {
                    break;
                }
            } catch (Exception $e) {}
            $this->typeNumber++;
        }

        if ($this->typeNumber > 10) {
            $this->typeNumber = 10;
        }

        $this->makeImpl(false, $this->getBestMaskPattern());
    }

    private function makeImpl(bool $test, int $maskPattern): void {
        $this->moduleCount = $this->typeNumber * 4 + 17;
        $this->modules = array_fill(0, $this->moduleCount, array_fill(0, $this->moduleCount, null));

        $this->setupPositionProbePattern(0, 0);
        $this->setupPositionProbePattern($this->moduleCount - 7, 0);
        $this->setupPositionProbePattern(0, $this->moduleCount - 7);
        $this->setupPositionAdjustPattern();
        $this->setupTimingPattern();
        $this->setupTypeInfo($test, $maskPattern);

        if ($this->typeNumber >= 7) {
            $this->setupTypeNumber($test);
        }

        $data = self::createData($this->typeNumber, $this->errorCorrectLevel, $this->qrDataList);
        $this->mapData($data, $maskPattern);
    }

    private function setupPositionProbePattern(int $row, int $col): void {
        for ($r = -1; $r <= 7; $r++) {
            if ($row + $r <= -1 || $this->moduleCount <= $row + $r) continue;
            for ($c = -1; $c <= 7; $c++) {
                if ($col + $c <= -1 || $this->moduleCount <= $col + $c) continue;
                if ((0 <= $r && $r <= 6 && ($c === 0 || $c === 6))
                    || (0 <= $c && $c <= 6 && ($r === 0 || $r === 6))
                    || (2 <= $r && $r <= 4 && 2 <= $c && $c <= 4)) {
                    $this->modules[$row + $r][$col + $c] = true;
                } else {
                    $this->modules[$row + $r][$col + $c] = false;
                }
            }
        }
    }

    private function getBestMaskPattern(): int {
        $minLostPoint = 0;
        $pattern = 0;
        for ($i = 0; $i < 8; $i++) {
            $this->makeImpl(true, $i);
            $lostPoint = QRUtil::getLostPoint($this);
            if ($i === 0 || $minLostPoint > $lostPoint) {
                $minLostPoint = $lostPoint;
                $pattern = $i;
            }
        }
        return $pattern;
    }

    private function setupTimingPattern(): void {
        for ($r = 8; $r < $this->moduleCount - 8; $r++) {
            if ($this->modules[$r][6] !== null) continue;
            $this->modules[$r][6] = ($r % 2 === 0);
        }
        for ($c = 8; $c < $this->moduleCount - 8; $c++) {
            if ($this->modules[6][$c] !== null) continue;
            $this->modules[6][$c] = ($c % 2 === 0);
        }
    }

    private function setupPositionAdjustPattern(): void {
        $pos = QRUtil::getPatternPosition($this->typeNumber);
        $len = count($pos);
        for ($i = 0; $i < $len; $i++) {
            for ($j = 0; $j < $len; $j++) {
                $row = $pos[$i];
                $col = $pos[$j];
                if ($this->modules[$row][$col] !== null) continue;
                for ($r = -2; $r <= 2; $r++) {
                    for ($c = -2; $c <= 2; $c++) {
                        if (abs($r) === 2 || abs($c) === 2 || ($r === 0 && $c === 0)) {
                            $this->modules[$row + $r][$col + $c] = true;
                        } else {
                            $this->modules[$row + $r][$col + $c] = false;
                        }
                    }
                }
            }
        }
    }

    private function setupTypeNumber(bool $test): void {
        $bits = QRUtil::getBCHTypeNumber($this->typeNumber);
        for ($i = 0; $i < 18; $i++) {
            $mod = (!$test && ((($bits >> $i) & 1) === 1));
            $this->modules[intdiv($i, 3)][$i % 3 + $this->moduleCount - 8 - 3] = $mod;
        }
        for ($i = 0; $i < 18; $i++) {
            $mod = (!$test && ((($bits >> $i) & 1) === 1));
            $this->modules[$i % 3 + $this->moduleCount - 8 - 3][intdiv($i, 3)] = $mod;
        }
    }

    private function setupTypeInfo(bool $test, int $maskPattern): void {
        $data = ($this->errorCorrectLevel << 3) | $maskPattern;
        $bits = QRUtil::getBCHTypeInfo($data);

        for ($i = 0; $i < 15; $i++) {
            $mod = (!$test && ((($bits >> $i) & 1) === 1));
            if ($i < 6) {
                $this->modules[$i][8] = $mod;
            } elseif ($i < 8) {
                $this->modules[$i + 1][8] = $mod;
            } else {
                $this->modules[$this->moduleCount - 15 + $i][8] = $mod;
            }
        }

        for ($i = 0; $i < 15; $i++) {
            $mod = (!$test && ((($bits >> $i) & 1) === 1));
            if ($i < 8) {
                $this->modules[8][$this->moduleCount - $i - 1] = $mod;
            } elseif ($i < 9) {
                $this->modules[8][15 - $i - 1 + 1] = $mod;
            } else {
                $this->modules[8][15 - $i - 1] = $mod;
            }
        }

        $this->modules[$this->moduleCount - 8][8] = !$test;
    }

    private function mapData(array $data, int $maskPattern): void {
        $inc = -1;
        $row = $this->moduleCount - 1;
        $bitIndex = 7;
        $byteIndex = 0;
        $totalBytes = count($data);

        for ($col = $this->moduleCount - 1; $col > 0; $col -= 2) {
            if ($col === 6) $col--;
            while (true) {
                for ($c = 0; $c < 2; $c++) {
                    if ($this->modules[$row][$col - $c] === null) {
                        $dark = false;
                        if ($byteIndex < $totalBytes) {
                            $dark = ((($data[$byteIndex] >> $bitIndex) & 1) === 1);
                        }
                        $mask = QRUtil::getMask($maskPattern, $row, $col - $c);
                        if ($mask) $dark = !$dark;
                        $this->modules[$row][$col - $c] = $dark;
                        $bitIndex--;
                        if ($bitIndex === -1) {
                            $byteIndex++;
                            $bitIndex = 7;
                        }
                    }
                }
                $row += $inc;
                if ($row < 0 || $this->moduleCount <= $row) {
                    $row -= $inc;
                    $inc = -$inc;
                    break;
                }
            }
        }
    }

    private static function createData(int $typeNumber, int $errorCorrectLevel, array $dataList): array {
        $rsBlocks = QRRSBlock::getRSBlocks($typeNumber, $errorCorrectLevel);
        $buffer = new QRBitBuffer();

        foreach ($dataList as $data) {
            $buffer->put($data->mode, 4);
            $buffer->put($data->getLength(), QRUtil::getLengthInBits($data->mode, $typeNumber));
            $data->write($buffer);
        }

        $totalDataCount = 0;
        foreach ($rsBlocks as $b) {
            $totalDataCount += $b->dataCount;
        }

        if ($buffer->getLengthInBits() > $totalDataCount * 8) {
            throw new Exception("code length overflow. (" . $buffer->getLengthInBits() . ">" . ($totalDataCount * 8) . ")");
        }

        if ($buffer->getLengthInBits() + 4 <= $totalDataCount * 8) {
            $buffer->put(0, 4);
        }

        while ($buffer->getLengthInBits() % 8 !== 0) {
            $buffer->putBit(false);
        }

        while (true) {
            if ($buffer->getLengthInBits() >= $totalDataCount * 8) break;
            $buffer->put(0xEC, 8);
            if ($buffer->getLengthInBits() >= $totalDataCount * 8) break;
            $buffer->put(0x11, 8);
        }

        return self::createBytes($buffer, $rsBlocks);
    }

    private static function createBytes(QRBitBuffer $buffer, array $rsBlocks): array {
        $offset = 0;
        $maxDcCount = 0;
        $maxEcCount = 0;
        $blockCount = count($rsBlocks);
        $dcdata = array_fill(0, $blockCount, []);
        $ecdata = array_fill(0, $blockCount, []);

        for ($r = 0; $r < $blockCount; $r++) {
            $dcCount = $rsBlocks[$r]->dataCount;
            $ecCount = $rsBlocks[$r]->totalCount - $dcCount;
            $maxDcCount = max($maxDcCount, $dcCount);
            $maxEcCount = max($maxEcCount, $ecCount);

            $dcdata[$r] = array_fill(0, $dcCount, 0);
            for ($i = 0; $i < $dcCount; $i++) {
                $dcdata[$r][$i] = 0xFF & $buffer->buffer[$i + $offset];
            }
            $offset += $dcCount;

            $rsPoly = QRUtil::getErrorCorrectPolynomial($ecCount);
            $rawPoly = new QRPolynomial($dcdata[$r], $rsPoly->getLength() - 1);
            $modPoly = $rawPoly->mod($rsPoly);
            $ecdata[$r] = array_fill(0, $rsPoly->getLength() - 1, 0);
            for ($i = 0; $i < count($ecdata[$r]); $i++) {
                $modIndex = $i + $modPoly->getLength() - count($ecdata[$r]);
                $ecdata[$r][$i] = ($modIndex >= 0) ? $modPoly->get($modIndex) : 0;
            }
        }

        $totalCodeCount = 0;
        foreach ($rsBlocks as $b) {
            $totalCodeCount += $b->totalCount;
        }

        $data = array_fill(0, $totalCodeCount, 0);
        $index = 0;

        for ($i = 0; $i < $maxDcCount; $i++) {
            for ($r = 0; $r < $blockCount; $r++) {
                if ($i < count($dcdata[$r])) {
                    $data[$index++] = $dcdata[$r][$i];
                }
            }
        }

        for ($i = 0; $i < $maxEcCount; $i++) {
            for ($r = 0; $r < $blockCount; $r++) {
                if ($i < count($ecdata[$r])) {
                    $data[$index++] = $ecdata[$r][$i];
                }
            }
        }

        return $data;
    }

    /**
     * Render as clean, scalable vector SVG string
     */
    public function renderSvg(int $size = 280, int $margin = 4, string $fg = '#0f172a', string $bg = '#ffffff'): string {
        $count = $this->getModuleCount();
        $viewBoxSize = $count + $margin * 2;
        $rects = [];

        for ($r = 0; $r < $count; $r++) {
            for ($c = 0; $c < $count; $c++) {
                if ($this->isDark($r, $c)) {
                    $x = $c + $margin;
                    $y = $r + $margin;
                    $rects[] = "<rect x='{$x}' y='{$y}' width='1' height='1'/>";
                }
            }
        }

        $rectString = implode('', $rects);
        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" version="1.1" viewBox="0 0 {$viewBoxSize} {$viewBoxSize}" width="{$size}" height="{$size}" shape-rendering="crispEdges">
  <rect width="100%" height="100%" fill="{$bg}"/>
  <g fill="{$fg}">
    {$rectString}
  </g>
</svg>
SVG;
    }

    /**
     * Render as Data URI for direct HTML img tag embedding
     */
    public function renderDataUri(int $size = 280, int $margin = 4, string $fg = '#0f172a', string $bg = '#ffffff'): string {
        $svg = $this->renderSvg($size, $margin, $fg, $bg);
        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }

    /**
     * Render as PNG stream (using GD if enabled, fallback to SVG)
     */
    public function renderPng(int $size = 300, int $margin = 4): void {
        if (function_exists('imagecreatetruecolor')) {
            $count = $this->getModuleCount();
            $totalModules = $count + ($margin * 2);
            $moduleSize = (int)max(1, floor($size / $totalModules));
            $actualSize = $totalModules * $moduleSize;

            $im = imagecreatetruecolor($actualSize, $actualSize);
            $white = imagecolorallocate($im, 255, 255, 255);
            $black = imagecolorallocate($im, 15, 23, 42);

            imagefilledrectangle($im, 0, 0, $actualSize, $actualSize, $white);

            for ($r = 0; $r < $count; $r++) {
                for ($c = 0; $c < $count; $c++) {
                    if ($this->isDark($r, $c)) {
                        $x1 = ($c + $margin) * $moduleSize;
                        $y1 = ($r + $margin) * $moduleSize;
                        imagefilledrectangle($im, $x1, $y1, $x1 + $moduleSize - 1, $y1 + $moduleSize - 1, $black);
                    }
                }
            }

            header('Content-Type: image/png');
            header('Content-Disposition: inline; filename="qrcode.png"');
            imagepng($im);
            imagedestroy($im);
            exit;
        } else {
            // Fallback to SVG download
            header('Content-Type: image/svg+xml');
            header('Content-Disposition: inline; filename="qrcode.svg"');
            echo $this->renderSvg($size, $margin);
            exit;
        }
    }

    // Static Factory Helpers
    public static function create(string $text, int $errorLevel = QRErrorCorrectLevel::M): self {
        $qr = new self(4, $errorLevel);
        $qr->addData($text);
        $qr->make();
        return $qr;
    }

    public static function svg(string $text, int $size = 280): string {
        return self::create($text)->renderSvg($size);
    }

    public static function dataUri(string $text, int $size = 280): string {
        return self::create($text)->renderDataUri($size);
    }
}
