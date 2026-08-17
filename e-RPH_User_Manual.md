# e-RPH System User Manual

## Table of Contents

1. [Introduction](#introduction)
2. [System Requirements](#system-requirements)
3. [Getting Started](#getting-started)
4. [Login and Authentication](#login-and-authentication)
5. [Dashboard Overview](#dashboard-overview)
6. [Teacher Functions](#teacher-functions)
7. [Administrator Functions](#administrator-functions)
8. [Profile Management](#profile-management)
9. [System Settings](#system-settings)
10. [Troubleshooting](#troubleshooting)
11. [Appendix](#appendix)

---

## Introduction

### What is e-RPH?

e-RPH (Electronic Rancangan Pengajaran Harian) is a comprehensive digital teaching management system designed to help educators manage their daily teaching activities, record teaching sessions, and generate reports efficiently. The system supports multiple languages (English, Chinese, Malay) and provides both teacher and administrator interfaces.

### Key Features

- **Teaching Record Management**: Create, view, and manage daily teaching records
- **Multi-language Support**: Interface available in English, Chinese, and Malay
- **User Management**: Comprehensive user administration for system administrators
- **Class & Subject Management**: Organize classes, subjects, and chapters
- **PDF Export**: Generate and export teaching records as PDF documents
- **Responsive Design**: Works on desktop and mobile devices
- **Theme Support**: Light and dark theme options

---

## System Requirements

### Minimum Requirements

- **Web Browser**: Chrome 80+, Firefox 75+, Safari 13+, Edge 80+
- **Internet Connection**: Stable internet connection required
- **Screen Resolution**: Minimum 1024x768 pixels
- **JavaScript**: Must be enabled in browser

### Recommended Requirements

- **Web Browser**: Latest version of Chrome, Firefox, Safari, or Edge
- **Screen Resolution**: 1920x1080 pixels or higher
- **Internet Connection**: High-speed broadband connection

---

## Getting Started

### Accessing the System

1. Open your web browser
2. Navigate to the e-RPH system URL provided by your administrator
3. You will be redirected to the login page

### First Time Setup

If you are a new user, contact your system administrator to:
- Create your user account
- Set your initial password
- Assign appropriate user role (Teacher or Administrator)

---

## Login and Authentication

### Logging In

1. **Navigate to Login Page**
   - Open your web browser
   - Go to the e-RPH system URL
   - You will see the login page

2. **Enter Credentials**
   - Enter your username in the "Username" field
   - Enter your password in the "Password" field
   - Select your preferred display mode (Desktop or Mobile)

3. **Language Selection**
   - Choose your preferred language from the dropdown:
     - 🌐 EN (English)
     - 🇲🇾 BM (Malay)

4. **Sign In**
   - Click the "Sign In" button
   - You will be redirected to the dashboard upon successful login

### Login Troubleshooting

**Invalid Username or Password**
- Verify your username and password are correct
- Check for typos in your credentials
- Contact your administrator if you forgot your password

**Account Locked**
- Contact your system administrator
- Wait for account to be unlocked

**Browser Issues**
- Clear your browser cache and cookies
- Try a different web browser
- Ensure JavaScript is enabled

### Logging Out

1. Click on your username in the top-right corner
2. Select "Logout" from the dropdown menu
3. You will be redirected to the login page

---

## Dashboard Overview

The e-RPH dashboard is your central command center for managing teaching activities. The interface is designed with numbered sections for easy navigation and understanding. Let's explore each section step by step:

### Dashboard Layout Overview

The dashboard consists of three main areas:

- **Top Navigation Bar**: Contains system title, user information, and logout button
- **Sidebar Navigation**: Main menu for accessing different features (marked with house icon)
- **Main Content Area**: Displays dashboard statistics, charts, and recent activities

### Detailed Dashboard Sections

#### 📊 Section 1: Dashboard Summary Cards

The top section displays four key summary cards with important statistics:

**🔵 Card 1: Total Facilities (Jumlah Fasiliti)**
- Shows the total number of facilities available in the system
- In this example, there are **3 facilities** registered

**🟢 Card 2: Total Users (Jumlah Pengguna)**
- Displays the total number of registered users in the system
- Currently showing **3 users**

**🟡 Card 3: Unresolved Complaints (Aduan Belum Selesai)**
- Shows the number of pending complaints that need attention
- In this case, there are **0 unresolved complaints**

**🔴 Card 4: Unchecked Bookings (Tempahan Belum Disemak)**
- Indicates the number of booking requests that are waiting for approval
- Currently showing **2 unchecked bookings**

#### 📈 Section 2: Top 5 Most Popular Facilities (TOP 5 Fasiliti Paling Popular)

This middle section provides insights into facility usage through visual charts and data tables:

**Pie Chart Analysis**
The pie chart shows the distribution of bookings among different facilities:
- **Lab2 (Blue)**: Most popular facility with the largest share
- **Lab1 (Green)**: Second most popular facility
- **Lab3 (Yellow)**: Least popular facility with the smallest share

**Bar Chart Analysis**
The horizontal bar chart displays the "Number of Bookings" for each facility:
- **Lab2**: 5 bookings (longest bar)
- **Lab1**: 4 bookings (medium bar)
- **Lab3**: 1 booking (shortest bar)

**Data Table**
The table provides a clear numerical breakdown:

| Facility Name (Nama Fasiliti) | Number of Bookings (Bilangan Tempahan) |
|-------------------------------|----------------------------------------|
| Lab2                          | 5                                       |
| Lab1                          | 4                                       |
| Lab3                          | 1                                       |

#### 📋 Section 3: Latest Booking Records (Rekod Tempahan Terkini)

The bottom section displays recent booking activities in a detailed table format:

**Booking Records Table**
The table shows the most recent booking requests with the following columns:
- **User (Pengguna)**: Name of the person who made the booking
- **Facility (Fasiliti)**: The facility being booked
- **Start Time (Masa Mula)**: When the booking starts
- **End Time (Masa Tamat)**: When the booking ends
- **Status**: Current status of the booking

**Example Booking Record**
In the current view, there is one booking record:
- **User**: zero
- **Facility**: Lab3
- **Start Time**: 2025-07-30 07:30:00
- **End Time**: 2025-07-30 08:00:00
- **Status**: Belum Disemak (Unchecked)

### Sidebar Navigation Menu

The sidebar (marked with house icon) provides access to all system functions:

**For All Users:**
- 🏠 **Dashboard (Laman Utama)** - System overview (currently active)
- 📊 **View Teaching Records (Semakan Tempahan)** - Browse teaching records
- ➕ **Add Teaching Record** - Create new teaching records
- 👤 **Profile** - Manage personal information
- 🚪 **Logout** - Sign out of the system

**For Administrators Only:**
- 👥 **Manage Users (Pengurusan Guru)** - User administration
- ⚙️ **Manage Class (Pengurusan Fasiliti)** - Class management
- 📚 **Manage Subject (Pengurusan Aduan)** - Subject management
- 📑 **Manage Chapter** - Chapter management

### How to Use the Dashboard

1. **Step 1**: Review the summary cards to get a quick overview of system status
2. **Step 2**: Check the popular facilities section to understand usage patterns
3. **Step 3**: Review recent booking records to see current activities
4. **Step 4**: Use the sidebar navigation to access specific features

---

## Teacher Functions

### Adding Teaching Records

1. **Access Add Teaching Record**
   - Click "Add Teaching Record" (➕) in the sidebar
   - Or click the plus icon in the dashboard

2. **Fill in Teaching Information**
   - **Class**: Select the class you're teaching
   - **Subject**: Choose the subject
   - **Chapter**: Select the specific chapter
   - **Topic**: Enter the teaching topic
   - **Teaching Date**: Select the date
   - **Start Time**: Enter start time
   - **End Time**: Enter end time
   - **Notes**: Add any additional notes (optional)

3. **Submit Record**
   - Review all information
   - Click "Add Teaching Record" button
   - You will see a success message

### Viewing Teaching Records

1. **Access Teaching Records**
   - Click "View Teaching Records" (📊) in the sidebar

2. **Filter Records**
   - Use filters to find specific records:
     - Class filter
     - Subject filter
     - Chapter filter
     - Date range
     - Teacher filter

3. **View Record Details**
   - Click "View" button next to any record
   - See complete information about the teaching session

4. **Edit Records**
   - Click "Edit" button to modify existing records
   - Make necessary changes
   - Save your updates

5. **Delete Records**
   - Click "Delete" button to remove records
   - Confirm deletion in the popup dialog

### Exporting Teaching Records

1. **Select Records to Export**
   - Use checkboxes to select specific records
   - Or use "Select All" to export all records

2. **Choose Export Language**
   - Select preferred language for the PDF
   - Options: English, Chinese, Malay, or Auto Detect

3. **Generate PDF**
   - Click "Export Selected PDF" button
   - The system will generate a PDF report
   - Download the PDF file

---

## Administrator Functions

### User Management

**Creating New Users**

1. **Access User Management**
   - Click "Manage Users" (👥) in the sidebar
   - Only administrators can access this feature

2. **Add New User**
   - Click "Create New User" button
   - Fill in user details:
     - Username (minimum 3 characters)
     - Password (minimum 6 characters with letters and numbers)
     - Role (Admin or Teacher)
   - Click "Save User"

**Editing Users**

1. **Find User**
   - Use the user list to find the user
   - Click "Edit" button next to the user

2. **Modify Information**
   - Update username if needed
   - Change password (leave blank to keep current)
   - Modify user role
   - Click "Update" to save changes

**Deleting Users**

1. **Select User**
   - Find the user in the list
   - Click "Delete" button

2. **Confirm Deletion**
   - Read the warning message
   - Click "Confirm Delete" to proceed
   - Note: This action cannot be undone

### Class Management

**Adding New Classes**

1. **Access Class Management**
   - Click "Manage Class" (⚙️) in the sidebar

2. **Create New Class**
   - Enter class name (e.g., 1A, 2B)
   - Select form type (Lower Form or Upper Form)
   - Click "Add Class"

**Managing Existing Classes**

- View all existing classes
- Edit class information
- Delete classes (if not in use)

### Subject Management

**Adding New Subjects**

1. **Access Subject Management**
   - Click "Manage Subject" (📚) in the sidebar

2. **Create New Subject**
   - Enter subject name (e.g., Mathematics, Physics)
   - Click "Add Subject"

**Managing Existing Subjects**

- View all subjects with usage count
- Edit subject names
- Delete subjects (if not in use)

### Chapter Management

**Adding New Chapters**

1. **Access Chapter Management**
   - Click "Manage Chapter" (📑) in the sidebar

2. **Create New Chapter**
   - Select subject
   - Enter textbook name
   - Enter textbook number
   - Enter chapter title
   - Click "Add Chapter"

**Managing Existing Chapters**

- View all chapters by subject
- Edit chapter information
- Delete chapters (if not in use)

---

## Profile Management

### Accessing Profile

1. **Navigate to Profile**
   - Click "Profile" (👤) in the sidebar
   - Or click on your username in the top-right corner

### Account Information

**View Account Details**
- Username
- User role
- Registration date
- Last login time

### Editing Profile

**Change Username**

1. **Access Edit Profile**
   - Click "Edit Profile" button

2. **Update Username**
   - Enter new username
   - Click "Update Username"
   - Username must be unique and at least 3 characters

**Change Password**

1. **Access Change Password**
   - Click "Change Password" button

2. **Update Password**
   - Enter current password
   - Enter new password
   - Confirm new password
   - Click "Change Password"
   - Password must be at least 6 characters with letters and numbers

---

## System Settings

### Language Settings

**Changing Interface Language**

1. **Access Language Selector**
   - Look for the language dropdown in the top navigation bar

2. **Select Language**
   - Choose from available options:
     - 🌐 EN (English)
     - 🇲🇾 BM (Malay)
   - The interface will immediately change to the selected language

### Theme Settings

**Switching Themes**

1. **Access Theme Toggle**
   - Click the theme button (🌓) in the top navigation bar

2. **Select Theme**
   - Light Theme: Bright, clean interface
   - Dark Theme: Dark background with light text
   - Your preference will be saved automatically

### Display Mode

**Desktop Mode**
- Full-featured interface
- All features available
- Recommended for desktop computers

**Mobile Mode**
- Optimized for mobile devices
- Simplified interface
- Touch-friendly controls

---

## Troubleshooting

### Common Issues

**Cannot Login**
- Verify username and password
- Check internet connection
- Clear browser cache
- Contact administrator

**Pages Not Loading**
- Refresh the page (F5 or Ctrl+R)
- Check internet connection
- Try a different browser
- Clear browser cache

**Features Not Working**
- Ensure JavaScript is enabled
- Check browser compatibility
- Clear browser cache and cookies
- Contact system administrator

**PDF Export Issues**
- Check if popup blockers are disabled
- Ensure sufficient disk space
- Try a different browser
- Contact administrator if problem persists

### Error Messages

**"Invalid username or password"**
- Double-check your credentials
- Contact administrator to reset password

**"Session expired"**
- Log in again
- Check if you've been inactive too long

**"Access denied"**
- You don't have permission for this feature
- Contact administrator for access

**"Database error"**
- Contact system administrator immediately
- This indicates a system problem

### Getting Help

**Contact Administrator**
- For account issues
- For technical problems
- For feature requests
- For system errors

**System Status**
- Check if the system is online
- Look for maintenance notifications
- Contact administrator if system is down

---

## Appendix

### Keyboard Shortcuts

- **F5**: Refresh page
- **Ctrl + F5**: Force refresh (clear cache)
- **Ctrl + R**: Refresh page
- **Escape**: Close dialogs
- **Tab**: Navigate between form fields
- **Enter**: Submit forms

### Browser Compatibility

**Supported Browsers:**
- Google Chrome (recommended)
- Mozilla Firefox
- Microsoft Edge
- Safari
- Opera

**Unsupported Browsers:**
- Internet Explorer (any version)
- Very old browser versions

### File Formats

**Supported for Export:**
- PDF (Portable Document Format)

**Supported for Import:**
- None (manual entry only)

### System Information

**Version**: 1.0
**Last Updated**: 2024
**Supported Languages**: English, Chinese, Malay
**Database**: MySQL
**Server**: Apache/PHP

### Contact Information

For technical support or questions about this system, please contact your system administrator.

---

**End of User Manual**

*This manual covers the basic functionality of the e-RPH system. For advanced features or specific use cases, please consult with your system administrator.*
