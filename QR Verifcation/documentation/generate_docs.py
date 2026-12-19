#!/usr/bin/env python3
"""
Generate Entity Relationship Diagram and System Workflow Diagram
Outputs high-resolution SVG and PNG images in documentation/
"""

import os
os.environ['MPLCONFIGDIR'] = '/tmp'
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.patches as patches

def draw_er_diagram():
    fig, ax = plt.subplots(figsize=(20, 13), dpi=200)
    ax.set_facecolor('#0f172a')
    fig.patch.set_facecolor('#0f172a')

    # Title
    plt.title("QR Code-Based Student Attendance Verification System\nEntity-Relationship (ER) Architecture Diagram", 
              fontsize=18, fontweight='bold', color='#ffffff', pad=25)

    # Entity boxes: [name, x, y, width, height, fields, color]
    entities = [
        # Center User
        {
            'name': 'USERS',
            'x': 8.5, 'y': 10.0, 'w': 3.0, 'h': 2.2,
            'fields': ['PK id : INT (AUTO)', 'username : VARCHAR(50) [UQ]', 'password : VARCHAR(255)', 'email : VARCHAR(100) [UQ]', 'role : ENUM(admin,faculty,student)', 'is_active : TINYINT(1)'],
            'color': '#3b82f6'
        },
        # Faculty
        {
            'name': 'FACULTY',
            'x': 1.5, 'y': 7.0, 'w': 3.2, 'h': 2.4,
            'fields': ['PK id : INT (AUTO)', 'FK user_id : INT [UQ -> USERS]', 'faculty_id : VARCHAR(30) [UQ]', 'first_name, last_name', 'department : VARCHAR(50)', 'designation : VARCHAR(50)', 'phone : VARCHAR(25)'],
            'color': '#8b5cf6'
        },
        # Students
        {
            'name': 'STUDENTS',
            'x': 15.3, 'y': 7.0, 'w': 3.2, 'h': 2.5,
            'fields': ['PK id : INT (AUTO)', 'FK user_id : INT [UQ -> USERS]', 'roll_number : VARCHAR(30) [UQ]', 'first_name, last_name', 'department, semester, batch', 'status : ENUM(active,...)'],
            'color': '#10b981'
        },
        # Courses
        {
            'name': 'COURSES',
            'x': 8.5, 'y': 6.0, 'w': 3.0, 'h': 2.3,
            'fields': ['PK id : INT (AUTO)', 'course_code : VARCHAR(20) [UQ]', 'course_name : VARCHAR(100)', 'department : VARCHAR(50)', 'credits : TINYINT', 'semester : TINYINT', 'status : ENUM(active,...)'],
            'color': '#06b6d4'
        },
        # Faculty Courses (N:M bridge)
        {
            'name': 'FACULTY_COURSES',
            'x': 1.5, 'y': 3.0, 'w': 3.2, 'h': 1.8,
            'fields': ['PK id : INT (AUTO)', 'FK faculty_id : INT -> FACULTY', 'FK course_id : INT -> COURSES', 'academic_year : VARCHAR(20)', 'assigned_at : DATETIME', 'UQ(faculty_id, course_id)'],
            'color': '#a855f7'
        },
        # Student Enrolments (N:M bridge)
        {
            'name': 'STUDENT_ENROLMENTS',
            'x': 15.3, 'y': 3.0, 'w': 3.2, 'h': 2.0,
            'fields': ['PK id : INT (AUTO)', 'FK student_id : INT -> STUDENTS', 'FK course_id : INT -> COURSES', 'academic_year : VARCHAR(20)', 'status : ENUM(enrolled,...)', 'UQ(student_id, course_id)'],
            'color': '#14b8a6'
        },
        # QR Tokens
        {
            'name': 'QR_TOKENS',
            'x': 15.3, 'y': 0.2, 'w': 3.2, 'h': 2.0,
            'fields': ['PK id : INT (AUTO)', 'FK student_id : INT -> STUDENTS', 'token_hash : VARCHAR(64) [SHA-256 UQ]', 'is_active : TINYINT(1)', 'generated_at : DATETIME', 'expires_at : DATETIME'],
            'color': '#eab308'
        },
        # Attendance Sessions
        {
            'name': 'ATTENDANCE_SESSIONS',
            'x': 5.0, 'y': 0.2, 'w': 3.4, 'h': 2.4,
            'fields': ['PK id : INT (AUTO)', 'session_code : VARCHAR(50) [UQ]', 'FK course_id : INT -> COURSES', 'FK faculty_id : INT -> FACULTY', 'title : VARCHAR(120)', 'session_date, start_time, end_time', 'status : ENUM(active,inactive,...)'],
            'color': '#f97316'
        },
        # Attendance Records
        {
            'name': 'ATTENDANCE_RECORDS',
            'x': 10.0, 'y': 0.2, 'w': 3.6, 'h': 2.5,
            'fields': ['PK id : INT (AUTO)', 'FK session_id : INT -> SESSIONS', 'FK student_id : INT -> STUDENTS', 'FK course_id : INT -> COURSES', 'status : ENUM(present,late,...)', 'verification_method : ENUM(qr,...)', 'UQ(session_id, student_id) [DUPLICATE GUARD]', 'verified_at : DATETIME'],
            'color': '#ef4444'
        }
    ]

    for ent in entities:
        # Card Background
        rect = patches.FancyBboxPatch(
            (ent['x'], ent['y']), ent['w'], ent['h'],
            boxstyle="round,pad=0.1,rounding_size=0.15",
            facecolor='#1e293b', edgecolor=ent['color'], linewidth=2
        )
        ax.add_patch(rect)

        # Header Pill
        header_rect = patches.FancyBboxPatch(
            (ent['x'], ent['y'] + ent['h'] - 0.45), ent['w'], 0.45,
            boxstyle="round,pad=0.05,rounding_size=0.1",
            facecolor=ent['color'], edgecolor=ent['color']
        )
        ax.add_patch(header_rect)

        ax.text(ent['x'] + ent['w']/2, ent['y'] + ent['h'] - 0.23, ent['name'],
                color='#ffffff', fontsize=11, fontweight='bold', ha='center', va='center')

        # Attributes
        line_y = ent['y'] + ent['h'] - 0.7
        for fld in ent['fields']:
            prefix_color = '#38bdf8' if 'PK' in fld else ('#f59e0b' if 'FK' in fld else '#cbd5e1')
            weight = 'bold' if ('PK' in fld or 'UQ' in fld) else 'normal'
            ax.text(ent['x'] + 0.15, line_y, fld, color=prefix_color, fontsize=8, va='center', fontweight=weight)
            line_y -= 0.24

    # Connectors (Relationships)
    def connect(x1, y1, x2, y2, label="", color='#94a3b8', style='-'):
        ax.annotate('', xy=(x2, y2), xytext=(x1, y1),
                    arrowprops=dict(arrowstyle="->", color=color, lw=1.5, ls=style))
        if label:
            mx, my = (x1 + x2)/2, (y1 + y2)/2
            ax.text(mx, my, label, color='#e2e8f0', fontsize=8, ha='center', va='center',
                    bbox=dict(boxstyle="round,pad=0.2", facecolor='#0f172a', edgecolor=color, lw=1))

    # USERS -> FACULTY (1:1)
    connect(8.5, 10.5, 4.7, 8.5, "1 : 1")
    # USERS -> STUDENTS (1:1)
    connect(11.5, 10.5, 15.3, 8.5, "1 : 1")
    # FACULTY -> FACULTY_COURSES (1:N)
    connect(3.1, 7.0, 3.1, 4.8, "1 : N")
    # COURSES -> FACULTY_COURSES (1:N)
    connect(8.5, 7.0, 4.7, 4.0, "1 : N")
    # STUDENTS -> STUDENT_ENROLMENTS (1:N)
    connect(16.9, 7.0, 16.9, 5.0, "1 : N")
    # COURSES -> STUDENT_ENROLMENTS (1:N)
    connect(11.5, 7.0, 15.3, 4.0, "1 : N")
    # STUDENTS -> QR_TOKENS (1:1 active)
    connect(16.9, 3.0, 16.9, 2.2, "1 : 1..N")
    # COURSES -> ATTENDANCE_SESSIONS (1:N)
    connect(9.5, 6.0, 7.0, 2.6, "1 : N")
    # FACULTY -> ATTENDANCE_SESSIONS (1:N)
    connect(3.1, 3.0, 5.5, 2.6, "1 : N")
    # SESSIONS -> ATTENDANCE_RECORDS (1:N)
    connect(8.4, 1.4, 10.0, 1.4, "1 : N")
    # STUDENTS -> ATTENDANCE_RECORDS (1:N)
    connect(15.3, 1.4, 13.6, 1.4, "1 : N")

    # Legend / Info Box
    legend_text = (
        "NOTATION & CONSTRAINTS:\n"
        "• PK = Primary Key (Auto-Increment)\n"
        "• FK = Foreign Key (CASCADE ON DELETE/UPDATE)\n"
        "• UQ = Unique Constraint\n"
        "• ATTENDANCE_RECORDS enforces UNIQUE(session_id, student_id)\n"
        "  guaranteeing zero duplicate attendance at the database level!"
    )
    ax.text(0.5, 11.2, legend_text, color='#94a3b8', fontsize=8.5, va='top',
            bbox=dict(boxstyle="round,pad=0.5", facecolor='#1e293b', edgecolor='#334155', lw=1.5))

    ax.set_xlim(0, 19.5)
    ax.set_ylim(-0.5, 13.0)
    ax.axis('off')
    plt.tight_layout()

    # Save SVG & PNG
    plt.savefig('documentation/er_diagram.svg', format='svg', bbox_inches='tight', facecolor='#0f172a')
    plt.savefig('documentation/er_diagram.png', format='png', dpi=200, bbox_inches='tight', facecolor='#0f172a')
    plt.close()
    print("Generated ER Diagram (SVG & PNG)")

def draw_workflow_diagram():
    fig, ax = plt.subplots(figsize=(20, 12), dpi=200)
    ax.set_facecolor('#0b1120')
    fig.patch.set_facecolor('#0b1120')

    plt.title("QR Code-Based Student Attendance Verification System\nEnd-to-End System Verification Workflow Diagram", 
              fontsize=18, fontweight='bold', color='#ffffff', pad=25)

    steps = [
        # Actor 1: Student
        {
            'x': 1.0, 'y': 8.0, 'w': 3.5, 'h': 2.8,
            'title': '1. STUDENT PORTAL',
            'desc': '• Logs in via username/password\n• Cryptographically generates random token:\n  bin2hex(random_bytes(24))\n• Computes SHA-256 hash\n• Stores ONLY hash in qr_tokens DB\n• Downloads pure Vector SVG or PNG',
            'color': '#3b82f6', 'pill': 'STUDENT ACTIONS'
        },
        # Actor 2: Faculty
        {
            'x': 5.5, 'y': 8.0, 'w': 3.5, 'h': 2.8,
            'title': '2. FACULTY PORTAL',
            'desc': '• Selects assigned course\n• Creates lecture session (date/time)\n• Activates attendance session\n• Opens camera-based scanner\n• Starts camera feed or uses manual token fallback',
            'color': '#8b5cf6', 'pill': 'FACULTY ACTIONS'
        },
        # Scanner HUD
        {
            'x': 10.0, 'y': 8.0, 'w': 3.5, 'h': 2.8,
            'title': '3. SCANNER HUD',
            'desc': '• Html5Qrcode captures frame\n• Extracts raw plain token\n• Gathers active session_id\n• Dispatches AJAX POST to:\n  index.php?page=verify-qr\n• Locks scanner during verify',
            'color': '#06b6d4', 'pill': 'CLIENT-SIDE SCAN'
        },
        # Verification Engine (Central Core)
        {
            'x': 14.5, 'y': 8.0, 'w': 4.5, 'h': 2.8,
            'title': '4. 6-STEP VERIFICATION ENGINE',
            'desc': 'STEP 1: Verify token & SHA-256 hash in DB\nSTEP 2: Confirm student status is active\nSTEP 3: Confirm session is valid & belongs to faculty\nSTEP 4: Confirm student enrolled in course\nSTEP 5: Check if already marked (prevent duplicate)\nSTEP 6: Atomic INSERT in DB transaction',
            'color': '#eab308', 'pill': 'BACKEND SECURITY CORE'
        },
        # Branch A: Success
        {
            'x': 14.5, 'y': 3.8, 'w': 4.5, 'h': 2.5,
            'title': '5A. VERIFIED (SUCCESS)',
            'desc': '• DB Transaction COMMITTED\n• Record inserted into attendance_records\n• Returns JSON: status=SUCCESS\n• Large EMERALD GREEN boarding-pass card\n• Double high chime sound played\n• Live table updated, auto-resumes in 2.5s',
            'color': '#10b981', 'pill': 'HTTP 200 SUCCESS'
        },
        # Branch B: Duplicate
        {
            'x': 8.0, 'y': 3.8, 'w': 5.0, 'h': 2.5,
            'title': '5B. ALREADY MARKED (DUPLICATE)',
            'desc': '• Prior attendance found for student & session\n• DB Transaction ROLLED BACK (No new row)\n• Returns JSON: status=DUPLICATE\n• Large AMBER YELLOW warning card\n• Displays original verification timestamp\n• Dual-tone warning chime, auto-resumes',
            'color': '#f59e0b', 'pill': 'HTTP 200 DUPLICATE'
        },
        # Branch C: Rejections
        {
            'x': 1.0, 'y': 3.8, 'w': 5.5, 'h': 2.5,
            'title': '5C. REJECTED (SECURITY CHECKS)',
            'desc': '• INVALID_QR : Hash not in DB or revoked\n• NOT_ENROLLED : Student not enrolled in course\n• INACTIVE_SESSION : Session is paused/closed\n• EXPIRED_SESSION : Outside session time window\n• UNAUTHORIZED_FACULTY : Access denied\n• Large CRIMSON RED rejection card + Buzz tone',
            'color': '#ef4444', 'pill': 'HTTP 200 REJECTION'
        },
        # Faculty Reporting & Audit
        {
            'x': 5.5, 'y': 0.2, 'w': 8.5, 'h': 2.2,
            'title': '6. AUDIT, LEDGER & REPORTING MODULE',
            'desc': '• Faculty filters attendance by course, date, and specific session\n• Displays Present List vs Absent List with real-time percentages\n• Generates and downloads official compliance report in CSV format\n• Admin reviews global university dashboard metrics and Chart.js trend charts',
            'color': '#38bdf8', 'pill': 'DATA EXPORT'
        }
    ]

    for s in steps:
        # Box
        rect = patches.FancyBboxPatch(
            (s['x'], s['y']), s['w'], s['h'],
            boxstyle="round,pad=0.1,rounding_size=0.15",
            facecolor='#1e293b', edgecolor=s['color'], linewidth=2
        )
        ax.add_patch(rect)

        # Header Pill
        header_rect = patches.FancyBboxPatch(
            (s['x'], s['y'] + s['h'] - 0.45), s['w'], 0.45,
            boxstyle="round,pad=0.05,rounding_size=0.1",
            facecolor=s['color'], edgecolor=s['color']
        )
        ax.add_patch(header_rect)

        ax.text(s['x'] + s['w']/2, s['y'] + s['h'] - 0.23, s['title'],
                color='#ffffff', fontsize=10, fontweight='bold', ha='center', va='center')

        # Description
        ax.text(s['x'] + 0.15, s['y'] + s['h'] - 0.65, s['desc'],
                color='#cbd5e1', fontsize=8.2, va='top', linespacing=1.4)

    # Connecting Flow Arrows
    def arrow(x1, y1, x2, y2, label="", color='#94a3b8'):
        ax.annotate('', xy=(x2, y2), xytext=(x1, y1),
                    arrowprops=dict(arrowstyle="->", color=color, lw=2))
        if label:
            mx, my = (x1 + x2)/2, (y1 + y2)/2
            ax.text(mx, my, label, color='#ffffff', fontsize=8, ha='center', va='center',
                    bbox=dict(boxstyle="round,pad=0.2", facecolor='#0b1120', edgecolor=color, lw=1))

    # Flow 1 -> 3
    arrow(4.5, 9.4, 5.5, 9.4, "Student Displays QR")
    arrow(9.0, 9.4, 10.0, 9.4, "Camera Reads QR")
    arrow(13.5, 9.4, 14.5, 9.4, "AJAX POST")

    # Flow 4 -> 5A (Success)
    arrow(16.7, 8.0, 16.7, 6.3, "All 6 Passed", color='#10b981')
    # Flow 4 -> 5B (Duplicate)
    arrow(15.5, 8.0, 11.5, 6.3, "Already Marked", color='#f59e0b')
    # Flow 4 -> 5C (Rejected)
    arrow(14.5, 8.0, 4.5, 6.3, "Check Failed", color='#ef4444')

    # Flow 5A -> 6
    arrow(14.5, 4.5, 11.0, 2.4, "Records Logged", color='#38bdf8')

    ax.set_xlim(0, 20.0)
    ax.set_ylim(-0.5, 12.0)
    ax.axis('off')
    plt.tight_layout()

    plt.savefig('documentation/workflow_diagram.svg', format='svg', bbox_inches='tight', facecolor='#0b1120')
    plt.savefig('documentation/workflow_diagram.png', format='png', dpi=200, bbox_inches='tight', facecolor='#0b1120')
    plt.close()
    print("Generated Workflow Diagram (SVG & PNG)")

if __name__ == '__main__':
    draw_er_diagram()
    draw_workflow_diagram()
