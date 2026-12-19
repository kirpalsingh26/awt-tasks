#!/usr/bin/env python3
"""
Generate 10 High-Fidelity UI Screenshots
Renders full application views including Dashboards, Camera Scanner HUD,
Instant Boarding-Pass Verification Overlays, and Reports.
"""

import os
os.environ['MPLCONFIGDIR'] = '/tmp'
import matplotlib
matplotlib.use('Agg')
import matplotlib.pyplot as plt
import matplotlib.patches as patches

def create_base_browser(title_text="SmartQR Attendance Verification Portal - http://localhost/qr-attendance", w=16, h=10):
    fig, ax = plt.subplots(figsize=(w, h), dpi=150)
    ax.set_facecolor('#f8fafc')
    fig.patch.set_facecolor('#ffffff')

    # Browser Window Frame
    frame = patches.Rectangle((0, 0), w, h, facecolor='#ffffff', edgecolor='#cbd5e1', linewidth=1)
    ax.add_patch(frame)

    # Browser Titlebar (Mac-style)
    titlebar = patches.Rectangle((0, h - 0.7), w, 0.7, facecolor='#f1f5f9', edgecolor='#e2e8f0', linewidth=1)
    ax.add_patch(titlebar)

    # Window dots
    ax.add_patch(patches.Circle((0.4, h - 0.35), 0.12, facecolor='#ef4444'))
    ax.add_patch(patches.Circle((0.75, h - 0.35), 0.12, facecolor='#f59e0b'))
    ax.add_patch(patches.Circle((1.1, h - 0.35), 0.12, facecolor='#10b981'))

    # Address bar
    addr = patches.FancyBboxPatch((2.0, h - 0.55), w - 4.0, 0.4, boxstyle="round,pad=0.05,rounding_size=0.1",
                                  facecolor='#ffffff', edgecolor='#cbd5e1', linewidth=1)
    ax.add_patch(addr)
    ax.text(2.3, h - 0.35, f"[SECURE] {title_text}", fontsize=9, va='center', color='#475569', fontfamily='sans-serif')

    return fig, ax

def add_navbar(ax, w, h, role="ADMINISTRATOR", user="Admin User"):
    # Navy Top Navbar
    nav = patches.Rectangle((0, h - 1.4), w, 0.7, facecolor='#0f172a', edgecolor='none')
    ax.add_patch(nav)

    # Brand
    ax.text(0.5, h - 1.05, "[QR] SmartQR Attendance System", fontsize=12, fontweight='bold', color='#ffffff', va='center')
    ax.text(6.0, h - 1.05, "Department of Computer Science & Engineering", fontsize=9, color='#94a3b8', va='center')

    # User Pill
    ax.add_patch(patches.FancyBboxPatch((w - 4.2, h - 1.25), 3.8, 0.4, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#1e293b', edgecolor='#334155'))
    ax.text(w - 4.0, h - 1.05, f"{role} | {user}", fontsize=9, fontweight='bold', color='#38bdf8', va='center')

def add_sidebar(ax, h, active="Dashboard", role="Admin"):
    # Sidebar
    sidebar = patches.Rectangle((0, 0), 2.8, h - 1.4, facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1)
    ax.add_patch(sidebar)

    ax.text(0.4, h - 1.8, f"{role.upper()} PORTAL", fontsize=8, fontweight='bold', color='#94a3b8')

    items = []
    if role == "Admin":
        items = ["Dashboard", "Manage Students", "Manage Faculty", "Manage Courses", "Course Enrolments", "Sessions", "Global Reports"]
    elif role == "Faculty":
        items = ["Dashboard", "Open QR Scanner", "Session Manager", "Attendance Reports"]
    else:
        items = ["My Dashboard", "My QR Code", "Enrolled Courses"]

    y = h - 2.2
    for item in items:
        is_active = (item == active)
        bg_col = '#0f172a' if is_active else '#ffffff'
        text_col = '#ffffff' if is_active else '#475569'
        weight = 'bold' if is_active else 'normal'

        if is_active:
            ax.add_patch(patches.FancyBboxPatch((0.2, y - 0.15), 2.4, 0.35, boxstyle="round,pad=0.05,rounding_size=0.08",
                                               facecolor=bg_col, edgecolor='none'))
        ax.text(0.4, y, f"- {item}", fontsize=9, color=text_col, fontweight=weight, va='center')
        y -= 0.45

# 1. Login Page
def shot_login():
    fig, ax = create_base_browser("http://localhost/qr-attendance/index.php?page=login", 12, 8)
    # Background pattern
    bg = patches.Rectangle((0, 0), 12, 7.3, facecolor='#f8fafc', edgecolor='none')
    ax.add_patch(bg)

    # Center card
    card = patches.FancyBboxPatch((3.5, 1.2), 5.0, 5.0, boxstyle="round,pad=0.1,rounding_size=0.2",
                                  facecolor='#ffffff', edgecolor='#cbd5e1', linewidth=1.5)
    ax.add_patch(card)

    # Card header
    header = patches.FancyBboxPatch((3.5, 5.3), 5.0, 0.9, boxstyle="round,pad=0.05,rounding_size=0.1",
                                    facecolor='#0f172a', edgecolor='none')
    ax.add_patch(header)
    ax.text(6.0, 5.8, "SmartQR University Portal", color='#ffffff', fontsize=12, fontweight='bold', ha='center', va='center')
    ax.text(6.0, 5.5, "Role-Based Secure Authentication", color='#94a3b8', fontsize=8, ha='center', va='center')

    # Fields
    ax.text(4.0, 4.8, "Username or Email", fontsize=9, color='#475569', fontweight='bold')
    ax.add_patch(patches.Rectangle((4.0, 4.3), 4.0, 0.35, facecolor='#f1f5f9', edgecolor='#cbd5e1'))
    ax.text(4.2, 4.47, "prof.sharma", fontsize=9, color='#0f172a')

    ax.text(4.0, 3.9, "Password", fontsize=9, color='#475569', fontweight='bold')
    ax.add_patch(patches.Rectangle((4.0, 3.4), 4.0, 0.35, facecolor='#f1f5f9', edgecolor='#cbd5e1'))
    ax.text(4.2, 3.57, "------------", fontsize=9, color='#0f172a')

    # Sign In Button
    btn = patches.FancyBboxPatch((4.0, 2.7), 4.0, 0.45, boxstyle="round,pad=0.05,rounding_size=0.1",
                                facecolor='#0f172a', edgecolor='none')
    ax.add_patch(btn)
    ax.text(6.0, 2.92, "Authenticate & Continue ->", color='#ffffff', fontsize=10, fontweight='bold', ha='center', va='center')

    # 1-Click Demo Buttons
    ax.text(6.0, 2.3, "— 1-Click Demo Credentials —", color='#64748b', fontsize=8, ha='center')
    demos = [("Admin", 4.0), ("Faculty", 5.4), ("Student", 6.8)]
    for d, x in demos:
        ax.add_patch(patches.FancyBboxPatch((x, 1.6), 1.2, 0.35, boxstyle="round,pad=0.05,rounding_size=0.08",
                                           facecolor='#e2e8f0', edgecolor='#cbd5e1'))
        ax.text(x + 0.6, 1.77, d, fontsize=8, ha='center', va='center', color='#1e293b', fontweight='bold')

    ax.set_xlim(0, 12)
    ax.set_ylim(0, 8)
    ax.axis('off')
    plt.tight_layout()
    plt.savefig('screenshots/01_login_page.png', format='png', dpi=150)
    plt.close()

# 2. Admin Dashboard
def shot_admin_dashboard():
    fig, ax = create_base_browser("http://localhost/qr-attendance/index.php?page=admin-dashboard", 16, 10)
    add_navbar(ax, 16, 10, "ADMIN", "admin")
    add_sidebar(ax, 10, "Dashboard", "Admin")

    # Content Area
    ax.text(3.3, 8.1, "Administrative Overview", fontsize=15, fontweight='bold', color='#0f172a')
    ax.text(3.3, 7.8, "Real-time attendance analytics, system infrastructure, and institutional metrics", fontsize=9, color='#64748b')

    # 5 KPI Cards
    kpis = [
        ("Total Students", "5", "#3b82f6", 3.3),
        ("Faculty Members", "2", "#8b5cf6", 5.8),
        ("Active Courses", "3", "#06b6d4", 8.3),
        ("Active Sessions", "2", "#f59e0b", 10.8),
        ("Verified Scans", "28", "#10b981", 13.3)
    ]
    for title, val, col, x in kpis:
        ax.add_patch(patches.FancyBboxPatch((x, 6.7), 2.3, 0.9, boxstyle="round,pad=0.05,rounding_size=0.1",
                                           facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
        ax.add_patch(patches.Rectangle((x, 6.7), 0.1, 0.9, facecolor=col, edgecolor='none'))
        ax.text(x + 0.25, 7.35, title, fontsize=8, color='#64748b', fontweight='bold')
        ax.text(x + 0.25, 6.95, val, fontsize=14, color='#0f172a', fontweight='bold')

    # Chart 1: Bar chart placeholder
    ax.add_patch(patches.FancyBboxPatch((3.3, 3.4), 7.2, 3.0, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
    ax.text(3.6, 6.1, "Attendance Scans by Course (Chart.js)", fontsize=10, fontweight='bold', color='#0f172a')
    bars = [("CS501", 18, 4.0), ("CS502", 12, 6.0), ("CS503", 9, 8.0)]
    for label, hgt, bx in bars:
        ax.add_patch(patches.Rectangle((bx, 3.8), 0.9, hgt*0.09, facecolor='#1e3a8a'))
        ax.text(bx + 0.45, 3.6, label, fontsize=8, ha='center', color='#475569')
        ax.text(bx + 0.45, 3.8 + hgt*0.09 + 0.1, str(hgt), fontsize=8, ha='center', color='#0f172a', fontweight='bold')

    # Chart 2: Trend chart placeholder
    ax.add_patch(patches.FancyBboxPatch((10.8, 3.4), 4.8, 3.0, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
    ax.text(11.1, 6.1, "7-Day Attendance Trend", fontsize=10, fontweight='bold', color='#0f172a')
    # Draw line
    pts_x = [11.2, 11.9, 12.6, 13.3, 14.0, 14.7, 15.2]
    pts_y = [4.1, 4.5, 4.3, 4.8, 5.2, 5.0, 5.6]
    for i in range(len(pts_x)-1):
        ax.plot([pts_x[i], pts_x[i+1]], [pts_y[i], pts_y[i+1]], color='#10b981', lw=2)
        ax.plot(pts_x[i], pts_y[i], 'o', color='#10b981', ms=4)
    ax.plot(pts_x[-1], pts_y[-1], 'o', color='#10b981', ms=4)

    # Recent Scans Table
    ax.add_patch(patches.FancyBboxPatch((3.3, 0.4), 12.3, 2.7, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
    ax.text(3.6, 2.8, "Recent Attendance Records (System-wide)", fontsize=10, fontweight='bold', color='#0f172a')
    rows = [
        ("CS2024-001", "Aarav Patel", "CS501 Advanced Web Tech", "qr_scan", "PRESENT", "Today, 10:14 AM"),
        ("CS2024-002", "Priya Nair", "CS501 Advanced Web Tech", "qr_scan", "PRESENT", "Today, 10:15 AM"),
        ("CS2024-003", "Rohan Gupta", "CS501 Advanced Web Tech", "qr_scan", "PRESENT", "Today, 10:16 AM")
    ]
    ry = 2.3
    for r in rows:
        ax.text(3.6, ry, r[0], fontsize=8, fontfamily='monospace', color='#0f172a')
        ax.text(5.2, ry, r[1], fontsize=8, fontweight='bold', color='#0f172a')
        ax.text(7.6, ry, r[2], fontsize=8, color='#475569')
        ax.text(11.2, ry, r[3], fontsize=8, color='#64748b')
        ax.add_patch(patches.FancyBboxPatch((12.4, ry-0.12), 1.0, 0.25, boxstyle="round,pad=0.02", facecolor='#dcfce7', edgecolor='#16a34a'))
        ax.text(12.9, ry, r[4], fontsize=7.5, color='#16a34a', fontweight='bold', ha='center')
        ax.text(14.0, ry, r[5], fontsize=8, color='#64748b')
        ry -= 0.4

    ax.set_xlim(0, 16)
    ax.set_ylim(0, 10)
    ax.axis('off')
    plt.tight_layout()
    plt.savefig('screenshots/02_admin_dashboard.png', format='png', dpi=150)
    plt.close()

# 3. Faculty Dashboard
def shot_faculty_dashboard():
    fig, ax = create_base_browser("http://localhost/qr-attendance/index.php?page=faculty-dashboard", 16, 10)
    add_navbar(ax, 16, 10, "FACULTY", "Dr. Rajesh Sharma")
    add_sidebar(ax, 10, "Dashboard", "Faculty")

    ax.text(3.3, 8.1, "Welcome, Dr. Rajesh Sharma", fontsize=15, fontweight='bold', color='#0f172a')
    ax.text(3.3, 7.8, "Associate Professor - Department of Computer Science & Engineering - ID: FAC-CS-101", fontsize=9, color='#64748b')

    # Quick Launch Scanner Banner
    banner = patches.FancyBboxPatch((3.3, 6.6), 12.3, 0.95, boxstyle="round,pad=0.05,rounding_size=0.15",
                                    facecolor='#0f172a', edgecolor='none')
    ax.add_patch(banner)
    ax.text(3.6, 7.25, "*LIVE NOW: Lecture 24: Secure QR Verification Architectures", fontsize=10, fontweight='bold', color='#ffffff')
    ax.text(3.6, 6.9, "CS501 - 00:00 - 23:59 - Enrolled: 4 students - Marked: 3 students", fontsize=8.5, color='#94a3b8')
    ax.add_patch(patches.FancyBboxPatch((12.5, 6.8), 2.8, 0.45, boxstyle="round,pad=0.05", facecolor='#f59e0b', edgecolor='none'))
    ax.text(13.9, 7.02, "Launch Scanner ->", fontsize=9, fontweight='bold', color='#000000', ha='center', va='center')

    # Assigned Courses
    ax.add_patch(patches.FancyBboxPatch((3.3, 2.5), 7.5, 3.8, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
    ax.text(3.6, 6.0, "Assigned Courses", fontsize=10, fontweight='bold', color='#0f172a')
    courses = [
        ("CS501", "Advanced Web Technologies", "4 Credits", "4 Enrolled", "2 Sessions"),
        ("CS503", "Network Security & Cryptography", "3 Credits", "4 Enrolled", "1 Session")
    ]
    cy = 5.2
    for c in courses:
        ax.add_patch(patches.FancyBboxPatch((3.5, cy - 0.4), 7.1, 0.8, boxstyle="round,pad=0.05", facecolor='#f8fafc', edgecolor='#e2e8f0'))
        ax.text(3.7, cy + 0.1, f"{c[0]} - {c[1]}", fontsize=9, fontweight='bold', color='#0f172a')
        ax.text(3.7, cy - 0.2, f"{c[2]} - {c[3]} - {c[4]}", fontsize=8, color='#64748b')
        cy -= 1.1

    # Live Recent Scans Feed
    ax.add_patch(patches.FancyBboxPatch((11.1, 2.5), 4.5, 3.8, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
    ax.text(11.4, 6.0, "Recent Scans Feed (Live)", fontsize=10, fontweight='bold', color='#0f172a')
    feeds = [
        ("Aarav Patel", "CS2024-001", "10:14:22 AM"),
        ("Priya Nair", "CS2024-002", "10:15:08 AM"),
        ("Rohan Gupta", "CS2024-003", "10:16:45 AM")
    ]
    fy = 5.2
    for f in feeds:
        ax.text(11.4, fy + 0.1, f[0], fontsize=8.5, fontweight='bold', color='#0f172a')
        ax.text(11.4, fy - 0.15, f"{f[1]} - {f[2]}", fontsize=8, color='#64748b')
        ax.add_patch(patches.FancyBboxPatch((14.3, fy - 0.12), 1.0, 0.25, boxstyle="round,pad=0.02", facecolor='#dcfce7', edgecolor='#16a34a'))
        ax.text(14.8, fy, "VERIFIED", fontsize=7, color='#16a34a', fontweight='bold', ha='center')
        fy -= 0.85

    ax.set_xlim(0, 16)
    ax.set_ylim(0, 10)
    ax.axis('off')
    plt.tight_layout()
    plt.savefig('screenshots/03_faculty_dashboard.png', format='png', dpi=150)
    plt.close()

# 4. Student Dashboard & QR
def shot_student_dashboard():
    fig, ax = create_base_browser("http://localhost/qr-attendance/index.php?page=student-dashboard", 16, 10)
    add_navbar(ax, 16, 10, "STUDENT", "Aarav Patel")
    add_sidebar(ax, 10, "My Dashboard", "Student")

    # Profile Header Banner
    ax.add_patch(patches.FancyBboxPatch((3.3, 7.3), 12.3, 1.2, boxstyle="round,pad=0.05,rounding_size=0.15",
                                       facecolor='#0f172a', edgecolor='none'))
    ax.text(3.6, 8.1, "Aarav Patel (CS2024-001)", fontsize=14, fontweight='bold', color='#ffffff')
    ax.text(3.6, 7.7, "Computer Science & Engineering - Semester 5 - Batch 2024-2028 - Status: ACTIVE", fontsize=9, color='#94a3b8')

    # 4 Stat Cards
    kpis = [
        ("Enrolled Courses", "3", "#3b82f6", 3.3),
        ("Total Sessions Held", "4", "#06b6d4", 6.4),
        ("Sessions Attended", "4", "#10b981", 9.5),
        ("Overall Attendance", "100%", "#10b981", 12.6)
    ]
    for title, val, col, x in kpis:
        ax.add_patch(patches.FancyBboxPatch((x, 6.0), 2.8, 0.9, boxstyle="round,pad=0.05,rounding_size=0.1",
                                           facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
        ax.add_patch(patches.Rectangle((x, 6.0), 0.1, 0.9, facecolor=col, edgecolor='none'))
        ax.text(x + 0.25, 6.65, title, fontsize=8, color='#64748b', fontweight='bold')
        ax.text(x + 0.25, 6.25, val, fontsize=13, color='#0f172a', fontweight='bold')

    # Student ID Card Preview
    ax.add_patch(patches.FancyBboxPatch((3.3, 1.2), 4.2, 4.4, boxstyle="round,pad=0.05,rounding_size=0.15",
                                       facecolor='#ffffff', edgecolor='#cbd5e1', linewidth=1.5))
    ax.add_patch(patches.FancyBboxPatch((3.3, 4.9), 4.2, 0.7, boxstyle="round,pad=0.05", facecolor='#0f172a', edgecolor='none'))
    ax.text(5.4, 5.25, "DIGITAL ATTENDANCE PASS", color='#ffffff', fontsize=8.5, fontweight='bold', ha='center')

    # Mock QR Code square
    ax.add_patch(patches.Rectangle((4.3, 2.7), 2.2, 2.0, facecolor='#0f172a'))
    ax.add_patch(patches.Rectangle((4.5, 3.8), 0.5, 0.5, facecolor='#ffffff'))
    ax.add_patch(patches.Rectangle((5.8, 3.8), 0.5, 0.5, facecolor='#ffffff'))
    ax.add_patch(patches.Rectangle((4.5, 2.9), 0.5, 0.5, facecolor='#ffffff'))

    ax.text(5.4, 2.3, "Aarav Patel", fontsize=10, fontweight='bold', color='#0f172a', ha='center')
    ax.text(5.4, 2.0, "CS2024-001", fontsize=9, fontfamily='monospace', color='#475569', ha='center')
    ax.text(5.4, 1.6, "Token: QRTK-STU01-AARAV...", fontsize=7.5, fontfamily='monospace', color='#64748b', ha='center')

    # Enrolled Courses Table
    ax.add_patch(patches.FancyBboxPatch((7.8, 1.2), 7.8, 4.4, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
    ax.text(8.1, 5.2, "Course Attendance Breakdown", fontsize=10, fontweight='bold', color='#0f172a')
    c_rows = [
        ("CS501", "Advanced Web Technologies", "Prof. Sharma", "2/2", "100%", "Eligible"),
        ("CS502", "Database Management Systems", "Prof. Verma", "1/1", "100%", "Eligible"),
        ("CS503", "Network Security", "Prof. Sharma", "1/1", "100%", "Eligible")
    ]
    cy = 4.5
    for cr in c_rows:
        ax.text(8.1, cy, cr[0], fontsize=8.5, fontweight='bold', color='#0f172a')
        ax.text(9.2, cy, cr[1], fontsize=8.5, color='#475569')
        ax.text(12.3, cy, cr[3], fontsize=8.5, fontweight='bold', color='#0f172a')
        ax.add_patch(patches.FancyBboxPatch((13.6, cy-0.12), 1.0, 0.25, boxstyle="round,pad=0.02", facecolor='#dcfce7', edgecolor='#16a34a'))
        ax.text(14.1, cy, cr[5], fontsize=7, color='#16a34a', fontweight='bold', ha='center')
        cy -= 0.9

    ax.set_xlim(0, 16)
    ax.set_ylim(0, 10)
    ax.axis('off')
    plt.tight_layout()
    plt.savefig('screenshots/04_student_dashboard_qr.png', format='png', dpi=150)
    plt.close()

# 5. QR Scanner Interface
def shot_scanner_interface():
    fig, ax = create_base_browser("http://localhost/qr-attendance/index.php?page=faculty-scanner", 16, 10)
    add_navbar(ax, 16, 10, "FACULTY", "Dr. Rajesh Sharma")
    add_sidebar(ax, 10, "Open QR Scanner", "Faculty")

    ax.text(3.3, 8.1, "Airport Boarding-Pass Attendance Terminal", fontsize=15, fontweight='bold', color='#0f172a')
    ax.text(3.3, 7.8, "High-speed camera barcode decoder with 6-step server-side cryptographic engine", fontsize=9, color='#64748b')

    # Viewport Card
    ax.add_patch(patches.FancyBboxPatch((3.3, 2.6), 7.8, 4.8, boxstyle="round,pad=0.05,rounding_size=0.15",
                                       facecolor='#0b1120', edgecolor='#334155', linewidth=1.5))

    # Targeting reticle
    rx, ry, rw, rh = 5.7, 3.8, 3.0, 2.4
    ax.add_patch(patches.Rectangle((rx, ry), rw, rh, fill=False, edgecolor='#38bdf8', lw=2, ls='--'))
    # Laser Scan beam
    ax.plot([rx, rx+rw], [ry+1.2, ry+1.2], color='#38bdf8', lw=2.5)

    # Scanner Status Pill
    ax.add_patch(patches.FancyBboxPatch((9.5, 6.8), 1.4, 0.35, boxstyle="round,pad=0.02", facecolor='#0284c7', edgecolor='none'))
    ax.text(10.2, 6.97, "SCANNING", color='#ffffff', fontsize=8, fontweight='bold', ha='center', va='center')

    # Manual Token Box
    ax.add_patch(patches.FancyBboxPatch((3.3, 1.0), 7.8, 1.2, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
    ax.text(3.6, 1.8, "Manual Token Entry Fallback", fontsize=8.5, fontweight='bold', color='#0f172a')
    ax.add_patch(patches.Rectangle((3.6, 1.25), 5.5, 0.35, facecolor='#f8fafc', edgecolor='#cbd5e1'))
    ax.text(3.8, 1.42, "QRTK-STU01-AARAV-4a8f9c2d1b7e6f3a", fontsize=8, fontfamily='monospace', color='#0f172a')
    ax.add_patch(patches.FancyBboxPatch((9.3, 1.25), 1.5, 0.35, boxstyle="round,pad=0.02", facecolor='#0f172a', edgecolor='none'))
    ax.text(10.05, 1.42, "Verify", color='#ffffff', fontsize=8.5, fontweight='bold', ha='center', va='center')

    # Metrics & Feed Right
    ax.add_patch(patches.FancyBboxPatch((11.4, 1.0), 4.2, 6.4, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
    ax.text(11.7, 7.0, "Session Metrics & Feed", fontsize=10, fontweight='bold', color='#0f172a')

    # Small counter boxes
    cnts = [("TOTAL", "3", "#475569", 11.6), ("VERIFIED", "3", "#16a34a", 12.6), ("DUPLICATE", "0", "#d97706", 13.6), ("REJECTED", "0", "#dc2626", 14.6)]
    for lbl, v, c, x in cnts:
        ax.add_patch(patches.FancyBboxPatch((x, 6.1), 0.9, 0.6, boxstyle="round,pad=0.02", facecolor='#f8fafc', edgecolor='#e2e8f0'))
        ax.text(x + 0.45, 6.5, lbl, fontsize=6.5, ha='center', color=c, fontweight='bold')
        ax.text(x + 0.45, 6.25, v, fontsize=10, ha='center', color=c, fontweight='bold')

    ax.set_xlim(0, 16)
    ax.set_ylim(0, 10)
    ax.axis('off')
    plt.tight_layout()
    plt.savefig('screenshots/05_qr_scanner_interface.png', format='png', dpi=150)
    plt.close()

# 6. Success Verification Screen (Green)
def shot_success_overlay():
    fig, ax = create_base_browser("http://localhost/qr-attendance/index.php?page=faculty-scanner", 14, 9)
    # Background dimmed
    ax.add_patch(patches.Rectangle((0, 0), 14, 8.3, facecolor='#064e3b'))

    # Boarding Pass Card
    card = patches.FancyBboxPatch((3.5, 1.2), 7.0, 5.8, boxstyle="round,pad=0.1,rounding_size=0.25",
                                  facecolor=(1.0, 1.0, 1.0, 0.1), edgecolor=(1.0, 1.0, 1.0, 0.3), linewidth=1.5)
    ax.add_patch(card)

    # Top Badge
    badge = patches.FancyBboxPatch((5.5, 6.1), 3.0, 0.45, boxstyle="round,pad=0.05,rounding_size=0.1",
                                  facecolor='#10b981', edgecolor='none')
    ax.add_patch(badge)
    ax.text(7.0, 6.32, "VERIFIED", color='#ffffff', fontsize=12, fontweight='bold', ha='center', va='center')

    # Big Check Circle
    ax.add_patch(patches.Circle((7.0, 5.1), 0.65, facecolor=(0.06, 0.72, 0.50, 0.3), edgecolor='#34d399', lw=2))
    ax.text(7.0, 5.1, "OK", color='#34d399', fontsize=26, fontweight='bold', ha='center', va='center')

    # Student Name & Roll
    ax.text(7.0, 4.0, "Aarav Patel", color='#ffffff', fontsize=18, fontweight='bold', ha='center')
    ax.text(7.0, 3.6, "ROLL: CS2024-001 - BATCH 2024-2028", color='#cbd5e1', fontsize=10, fontfamily='monospace', ha='center')
    ax.text(7.0, 3.2, "Attendance verified and recorded successfully into database ledger.", color='#a7f3d0', fontsize=9, ha='center')

    # Flight / Session Details Grid
    grid = patches.FancyBboxPatch((4.2, 1.8), 5.6, 1.1, boxstyle="round,pad=0.05,rounding_size=0.1",
                                 facecolor=(0.0, 0.0, 0.0, 0.25), edgecolor='none')
    ax.add_patch(grid)
    ax.text(4.5, 2.55, "COURSE", fontsize=7.5, color='#94a3b8', fontweight='bold')
    ax.text(4.5, 2.2, "CS501: Advanced Web Tech", fontsize=9, color='#ffffff', fontweight='bold')

    ax.text(7.8, 2.55, "TIMESTAMP", fontsize=7.5, color='#94a3b8', fontweight='bold')
    ax.text(7.8, 2.2, "Today, 10:14:22 AM", fontsize=9, color='#ffffff', fontweight='bold')

    ax.text(7.0, 1.45, "Resuming camera in 2.5s...", color='#94a3b8', fontsize=8, ha='center')

    ax.set_xlim(0, 14)
    ax.set_ylim(0, 9)
    ax.axis('off')
    plt.tight_layout()
    plt.savefig('screenshots/06_verification_success_green.png', format='png', dpi=150)
    plt.close()

# 7. Duplicate Scan Screen (Yellow)
def shot_duplicate_overlay():
    fig, ax = create_base_browser("http://localhost/qr-attendance/index.php?page=faculty-scanner", 14, 9)
    ax.add_patch(patches.Rectangle((0, 0), 14, 8.3, facecolor='#78350f'))

    card = patches.FancyBboxPatch((3.5, 1.2), 7.0, 5.8, boxstyle="round,pad=0.1,rounding_size=0.25",
                                  facecolor=(1.0, 1.0, 1.0, 0.1), edgecolor=(1.0, 1.0, 1.0, 0.3), linewidth=1.5)
    ax.add_patch(card)

    badge = patches.FancyBboxPatch((5.3, 6.1), 3.4, 0.45, boxstyle="round,pad=0.05,rounding_size=0.1",
                                  facecolor='#f59e0b', edgecolor='none')
    ax.add_patch(badge)
    ax.text(7.0, 6.32, "ALREADY MARKED", color='#000000', fontsize=11, fontweight='bold', ha='center', va='center')

    # Warning Circle
    ax.add_patch(patches.Circle((7.0, 5.1), 0.65, facecolor=(0.96, 0.62, 0.04, 0.3), edgecolor='#fbbf24', lw=2))
    ax.text(7.0, 5.1, "WARN", color='#fbbf24', fontsize=26, fontweight='bold', ha='center', va='center')

    ax.text(7.0, 4.0, "Aarav Patel", color='#ffffff', fontsize=18, fontweight='bold', ha='center')
    ax.text(7.0, 3.6, "ROLL: CS2024-001", color='#fde68a', fontsize=10, fontfamily='monospace', ha='center')
    ax.text(7.0, 3.2, "Attendance ALREADY recorded for this session. Duplicate rejected.", color='#fde68a', fontsize=9, ha='center')

    grid = patches.FancyBboxPatch((4.2, 1.8), 5.6, 1.1, boxstyle="round,pad=0.05,rounding_size=0.1",
                                 facecolor=(0.0, 0.0, 0.0, 0.25), edgecolor='none')
    ax.add_patch(grid)
    ax.text(4.5, 2.55, "COURSE", fontsize=7.5, color='#fde68a', fontweight='bold')
    ax.text(4.5, 2.2, "CS501: Advanced Web Tech", fontsize=9, color='#ffffff', fontweight='bold')

    ax.text(7.8, 2.55, "FIRST MARKED AT", fontsize=7.5, color='#fde68a', fontweight='bold')
    ax.text(7.8, 2.2, "Today, 10:14:22 AM", fontsize=9, color='#ffffff', fontweight='bold')

    ax.text(7.0, 1.45, "Resuming camera in 2.5s...", color='#fde68a', fontsize=8, ha='center')

    ax.set_xlim(0, 14)
    ax.set_ylim(0, 9)
    ax.axis('off')
    plt.tight_layout()
    plt.savefig('screenshots/07_verification_duplicate_yellow.png', format='png', dpi=150)
    plt.close()

# 8. Invalid QR Code (Red)
def shot_invalid_qr():
    fig, ax = create_base_browser("http://localhost/qr-attendance/index.php?page=faculty-scanner", 14, 9)
    ax.add_patch(patches.Rectangle((0, 0), 14, 8.3, facecolor='#7f1d1d'))

    card = patches.FancyBboxPatch((3.5, 1.2), 7.0, 5.8, boxstyle="round,pad=0.1,rounding_size=0.25",
                                  facecolor=(1.0, 1.0, 1.0, 0.1), edgecolor=(1.0, 1.0, 1.0, 0.3), linewidth=1.5)
    ax.add_patch(card)

    badge = patches.FancyBboxPatch((5.3, 6.1), 3.4, 0.45, boxstyle="round,pad=0.05,rounding_size=0.1",
                                  facecolor='#ef4444', edgecolor='none')
    ax.add_patch(badge)
    ax.text(7.0, 6.32, "INVALID QR CODE", color='#ffffff', fontsize=11, fontweight='bold', ha='center', va='center')

    ax.add_patch(patches.Circle((7.0, 5.1), 0.65, facecolor=(0.94, 0.27, 0.27, 0.3), edgecolor='#f87171', lw=2))
    ax.text(7.0, 5.1, "FAIL", color='#f87171', fontsize=26, fontweight='bold', ha='center', va='center')

    ax.text(7.0, 4.0, "Verification Failed", color='#ffffff', fontsize=18, fontweight='bold', ha='center')
    ax.text(7.0, 3.6, "TOKEN SIGNATURE NOT RECOGNIZED", color='#fecaca', fontsize=9.5, fontfamily='monospace', ha='center')
    ax.text(7.0, 3.2, "QR token does not exist in database or has expired/revoked.", color='#fca5a5', fontsize=9, ha='center')

    grid = patches.FancyBboxPatch((4.2, 1.8), 5.6, 1.1, boxstyle="round,pad=0.05,rounding_size=0.1",
                                 facecolor=(0.0, 0.0, 0.0, 0.25), edgecolor='none')
    ax.add_patch(grid)
    ax.text(4.5, 2.55, "SECURITY CODE", fontsize=7.5, color='#fca5a5', fontweight='bold')
    ax.text(4.5, 2.2, "INVALID_QR", fontsize=9, color='#ffffff', fontweight='bold')

    ax.text(7.8, 2.55, "ACTION TAKEN", fontsize=7.5, color='#fca5a5', fontweight='bold')
    ax.text(7.8, 2.2, "No Attendance Recorded", fontsize=9, color='#ffffff', fontweight='bold')

    ax.text(7.0, 1.45, "Resuming camera in 2.5s...", color='#fca5a5', fontsize=8, ha='center')

    ax.set_xlim(0, 14)
    ax.set_ylim(0, 9)
    ax.axis('off')
    plt.tight_layout()
    plt.savefig('screenshots/08_verification_invalid_red.png', format='png', dpi=150)
    plt.close()

# 9. Inactive Session (Red)
def shot_inactive_session():
    fig, ax = create_base_browser("http://localhost/qr-attendance/index.php?page=faculty-scanner", 14, 9)
    ax.add_patch(patches.Rectangle((0, 0), 14, 8.3, facecolor='#7f1d1d'))

    card = patches.FancyBboxPatch((3.5, 1.2), 7.0, 5.8, boxstyle="round,pad=0.1,rounding_size=0.25",
                                  facecolor=(1.0, 1.0, 1.0, 0.1), edgecolor=(1.0, 1.0, 1.0, 0.3), linewidth=1.5)
    ax.add_patch(card)

    badge = patches.FancyBboxPatch((5.3, 6.1), 3.4, 0.45, boxstyle="round,pad=0.05,rounding_size=0.1",
                                  facecolor='#ef4444', edgecolor='none')
    ax.add_patch(badge)
    ax.text(7.0, 6.32, "SESSION INACTIVE", color='#ffffff', fontsize=11, fontweight='bold', ha='center', va='center')

    ax.add_patch(patches.Circle((7.0, 5.1), 0.65, facecolor=(0.94, 0.27, 0.27, 0.3), edgecolor='#f87171', lw=2))
    ax.text(7.0, 5.1, "PAUSE", color='#f87171', fontsize=22, fontweight='bold', ha='center', va='center')

    ax.text(7.0, 4.0, "Session Not Open", color='#ffffff', fontsize=18, fontweight='bold', ha='center')
    ax.text(7.0, 3.6, "SESSION STATUS: INACTIVE", color='#fecaca', fontsize=9.5, fontfamily='monospace', ha='center')
    ax.text(7.0, 3.2, "Attendance cannot be recorded. Activate the session in Session Manager.", color='#fca5a5', fontsize=9, ha='center')

    grid = patches.FancyBboxPatch((4.2, 1.8), 5.6, 1.1, boxstyle="round,pad=0.05,rounding_size=0.1",
                                 facecolor=(0.0, 0.0, 0.0, 0.25), edgecolor='none')
    ax.add_patch(grid)
    ax.text(4.5, 2.55, "SESSION CODE", fontsize=7.5, color='#fca5a5', fontweight='bold')
    ax.text(4.5, 2.2, "SESS-2026-CS501-INACTIVE", fontsize=8.5, color='#ffffff', fontweight='bold')

    ax.text(7.8, 2.55, "STATUS", fontsize=7.5, color='#fca5a5', fontweight='bold')
    ax.text(7.8, 2.2, "Inactive (Paused)", fontsize=9, color='#ffffff', fontweight='bold')

    ax.text(7.0, 1.45, "Resuming camera in 2.5s...", color='#fca5a5', fontsize=8, ha='center')

    ax.set_xlim(0, 14)
    ax.set_ylim(0, 9)
    ax.axis('off')
    plt.tight_layout()
    plt.savefig('screenshots/09_verification_inactive_session.png', format='png', dpi=150)
    plt.close()

# 10. Attendance Reports & CSV
def shot_reports():
    fig, ax = create_base_browser("http://localhost/qr-attendance/index.php?page=faculty-reports", 16, 10)
    add_navbar(ax, 16, 10, "FACULTY", "Dr. Rajesh Sharma")
    add_sidebar(ax, 10, "Attendance Reports", "Faculty")

    ax.text(3.3, 8.1, "Attendance Reports & Analytics", fontsize=15, fontweight='bold', color='#0f172a')
    ax.text(3.3, 7.8, "Filter by course, date, and lecture session; export official verified reports as CSV", fontsize=9, color='#64748b')

    # CSV Export Button
    ax.add_patch(patches.FancyBboxPatch((12.5, 7.7), 2.8, 0.45, boxstyle="round,pad=0.05", facecolor='#16a34a', edgecolor='none'))
    ax.text(13.9, 7.92, "Export Report as CSV", color='#ffffff', fontsize=9, fontweight='bold', ha='center', va='center')

    # Filters Card
    ax.add_patch(patches.FancyBboxPatch((3.3, 6.4), 12.3, 1.0, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
    ax.text(3.6, 7.1, "Filters: Course: CS501 - Session: All Sessions - Status: Active", fontsize=8.5, color='#475569')

    # 4 Stat Cards
    kpis = [
        ("TOTAL ENROLLED", "4", "#3b82f6", 3.3),
        ("PRESENT / REGULAR", "3", "#16a34a", 6.4),
        ("ABSENT", "1", "#dc2626", 9.5),
        ("ATTENDANCE RATE", "75%", "#16a34a", 12.6)
    ]
    for title, val, col, x in kpis:
        ax.add_patch(patches.FancyBboxPatch((x, 5.2), 2.8, 0.9, boxstyle="round,pad=0.05,rounding_size=0.1",
                                           facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
        ax.add_patch(patches.Rectangle((x, 5.2), 0.1, 0.9, facecolor=col, edgecolor='none'))
        ax.text(x + 0.25, 5.85, title, fontsize=7.5, color='#64748b', fontweight='bold')
        ax.text(x + 0.25, 5.45, val, fontsize=13, color='#0f172a', fontweight='bold')

    # Table
    ax.add_patch(patches.FancyBboxPatch((3.3, 0.6), 12.3, 4.3, boxstyle="round,pad=0.05,rounding_size=0.1",
                                       facecolor='#ffffff', edgecolor='#e2e8f0', linewidth=1))
    ax.text(3.6, 4.6, "Course Attendance Ledger", fontsize=10, fontweight='bold', color='#0f172a')

    t_rows = [
        ("CS2024-001", "Aarav Patel", "Comp Science", "Sem 5", "2 / 2 sessions", "100%", "REGULAR"),
        ("CS2024-002", "Priya Nair", "Comp Science", "Sem 5", "2 / 2 sessions", "100%", "REGULAR"),
        ("CS2024-003", "Rohan Gupta", "Comp Science", "Sem 5", "2 / 2 sessions", "100%", "REGULAR"),
        ("CS2024-005", "Vikram Singh", "Comp Science", "Sem 5", "0 / 2 sessions", "0%", "SHORT ATTENDANCE")
    ]
    ty = 4.0
    for tr in t_rows:
        ax.text(3.6, ty, tr[0], fontsize=8, fontfamily='monospace', color='#0f172a')
        ax.text(5.0, ty, tr[1], fontsize=8.5, fontweight='bold', color='#0f172a')
        ax.text(7.2, ty, f"{tr[2]} - {tr[3]}", fontsize=8, color='#64748b')
        ax.text(9.8, ty, tr[4], fontsize=8, color='#0f172a')
        ax.text(12.0, ty, tr[5], fontsize=8.5, fontweight='bold', color='#16a34a' if tr[5] != '0%' else '#dc2626')
        bg_b = '#dcfce7' if 'REGULAR' in tr[6] else '#fee2e2'
        fg_b = '#16a34a' if 'REGULAR' in tr[6] else '#dc2626'
        ax.add_patch(patches.FancyBboxPatch((13.4, ty-0.12), 1.8, 0.25, boxstyle="round,pad=0.02", facecolor=bg_b, edgecolor=fg_b))
        ax.text(14.3, ty, tr[6], fontsize=7, color=fg_b, fontweight='bold', ha='center')
        ty -= 0.75

    ax.set_xlim(0, 16)
    ax.set_ylim(0, 10)
    ax.axis('off')
    plt.tight_layout()
    plt.savefig('screenshots/10_attendance_reports_csv.png', format='png', dpi=150)
    plt.close()

if __name__ == '__main__':
    shot_login()
    shot_admin_dashboard()
    shot_faculty_dashboard()
    shot_student_dashboard()
    shot_scanner_interface()
    shot_success_overlay()
    shot_duplicate_overlay()
    shot_invalid_qr()
    shot_inactive_session()
    shot_reports()
    print("Successfully generated all 10 application screenshots in screenshots/!")
