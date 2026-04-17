# School Management System

A comprehensive, modern, and fully responsive School Management System built with PHP, MySQL, HTML5, CSS3, and vanilla JavaScript. This system is designed to streamline school administration, enhance communication between stakeholders, and provide real-time access to academic information.

## 🚀 Features

### 📚 Core Functionality
- **Multi-role Authentication**: Admin, Teacher, and Student access levels
- **Role-based Access Control**: Secure permissions and data access
- **Responsive Design**: Works perfectly on Desktop, Tablet, and Mobile devices
- **Modern UI/UX**: Card-based layouts with smooth animations and transitions
- **Real-time Notifications**: Live announcement system with read tracking

### 👨‍💼 Admin Module
- **Dashboard**: Comprehensive overview with statistics and charts
- **Student Management**: Add, edit, delete students with profile photos
- **Teacher Management**: Complete teacher administration
- **Class & Subject Management**: Organize academic structure
- **Attendance Reports**: Detailed attendance analytics and filtering
- **Marks Management**: View and analyze student performance
- **Announcement System**: Create targeted announcements
- **User Management: Password reset and account management

### 👩‍🏫 Teacher Module
- **Teacher Dashboard**: Personalized overview with assigned classes
- **Class Management**: View assigned classes and subjects
- **Attendance Tracking**: Mark and update student attendance
- **Grade Entry**: Input and manage student marks with automatic grading
- **Student Profiles**: View student information with photos
- **Class Announcements**: Create announcements for assigned classes
- **Performance Analytics**: Track student progress

### 👨‍🎓 Student Module
- **Student Dashboard**: Personal academic overview
- **Profile Management**: View and update personal information
- **Attendance Tracking**: View attendance history and statistics
- **Grade Reports**: Access marks and performance analytics
- **Announcements**: View general and class-specific announcements
- **Progress Monitoring**: Track academic performance over time

### 🎨 Design & UX Features
- **Modern Dashboard UI**: 2024+ design trends
- **Card-based Layouts**: Soft shadows and rounded corners
- **Mobile-first Design**: Responsive on all devices
- **Sidebar Navigation**: Collapsible menu for mobile
- **Smooth Animations**: Hover effects and transitions
- **User-friendly Forms**: Clear labels and validation
- **Notification System**: Bell icon with badge counts
- **Profile Photos**: Circular user avatars
- **Clean Alerts**: Success and error messaging

## 🛠 Technology Stack

### Frontend
- **HTML5**: Semantic markup and modern features
- **CSS3**: Modern styling with animations and transitions
- **Vanilla JavaScript**: No external frameworks or libraries
- **Responsive Design**: Mobile-first approach

### Backend
- **PHP 7+**: Procedural programming (no frameworks)
- **MySQL**: Database with mysqli extension
- **Prepared Statements**: SQL injection prevention
- **Session Management**: Secure authentication

### Security Features
- **Password Hashing**: bcrypt/Argon2 algorithms
- **SQL Injection Prevention**: Prepared statements
- **XSS Protection**: Input sanitization and output encoding
- **Session Security**: Secure session management
- **Role-based Access**: Permission-based data access
- **File Upload Security**: Image validation and secure storage

## 📁 Project Structure

```
sms/
├── css/
│   └── style.css              # Complete CSS framework
├── js/
│   └── script.js              # JavaScript functionality
├── includes/
│   ├── db.php                 # Database connection and functions
│   ├── functions.php          # Helper functions
│   ├── header.php             # Common header with navigation
│   ├── footer.php             # Common footer
│   ├── get_announcement.php   # AJAX announcement handler
│   └── check_notifications.php # Notification checker
├── admin/
│   ├── dashboard.php          # Admin dashboard
│   ├── students.php           # Student management
│   ├── teachers.php           # Teacher management
│   ├── classes.php            # Class management
│   ├── subjects.php           # Subject management
│   ├── attendance.php         # Attendance reports
│   ├── marks.php              # Marks management
│   ├── announcements.php      # Announcement management
│   └── users.php              # User management
├── teacher/
│   ├── dashboard.php          # Teacher dashboard
│   ├── attendance.php         # Mark attendance
│   ├── marks.php              # Enter marks
│   ├── students.php           # View students
│   └── announcements.php      # Teacher announcements
├── student/
│   ├── dashboard.php          # Student dashboard
│   ├── profile.php            # Student profile
│   ├── attendance.php         # View attendance
│   ├── marks.php              # View marks
│   └── announcements.php      # Student announcements
├── uploads/
│   └── students/              # Student profile photos
├── login.php                  # Login page
├── logout.php                 # Logout handler
├── index.php                  # Entry point
├── database.sql               # Database schema
└── README.md                  # This file
```

## 🚀 Installation

### Prerequisites
- **XAMPP** or **WAMP** server environment
- **PHP 7.0** or higher
- **MySQL 5.6** or higher
- **Modern web browser** (Chrome, Firefox, Safari, Edge)

### Step-by-Step Installation

1. **Download/Clone the Project**
   ```bash
   git clone https://github.com/your-repo/school-management-system.git
   cd school-management-system
   ```

2. **Setup Database**
   - Start XAMPP/WAMP
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Create a new database named `school_management`
   - Import the `database.sql` file

3. **Configure Project**
   - Copy the project files to `C:/xampp/htdocs/sms/` (Windows)
   - Or `/var/www/html/sms/` (Linux)

4. **Access the Application**
   - Open your web browser
   - Navigate to `http://localhost/sms/`
   - You will be redirected to the login page

### Default Login Credentials

| Role      | Username | Password |
|-----------|----------|----------|
| Admin     | admin    | password |
| Teacher   | teacher1 | password |
| Student   | student1 | password |

## 📊 Database Schema

The system uses 9 main tables:

1. **users** - Authentication and user accounts
2. **students** - Student information and profiles
3. **teachers** - Teacher information and profiles
4. **classes** - Class organization
5. **subjects** - Subject management
6. **attendance** - Attendance tracking
7. **marks** - Student grades and assessments
8. **announcements** - Communication system
9. **announcement_reads** - Read tracking

## 🎯 Key Features Explained

### Authentication System
- Secure login with password hashing
- Session-based authentication
- Role-based redirects
- Automatic logout on session expiry

### Profile Photo System
- Secure file upload validation
- Image resizing and optimization
- Unique filename generation
- Default avatar fallback

### Notification System
- Real-time notification badge
- Read/unread tracking
- Targeted announcements
- AJAX-based updates

### Attendance Tracking
- Daily attendance marking
- Monthly/Yearly reports
- Attendance rate calculations
- Export functionality

### Grade Management
- Automatic grade calculation
- Performance analytics
- Subject-wise statistics
- Progress tracking

## 🔧 Configuration

### Database Settings
Edit `includes/db.php` to configure database connection:

```php
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'school_management';
```

### Upload Settings
Default upload limits:
- **File Size**: 2MB maximum
- **Allowed Formats**: JPG, PNG only
- **Storage**: `/uploads/students/` directory

## 🌟 Advanced Features

### Responsive Design
- Mobile-first approach
- Touch-friendly interfaces
- Adaptive layouts
- Performance optimization

### Security Measures
- Input validation and sanitization
- SQL injection prevention
- XSS protection
- CSRF protection
- File upload security

### Performance Optimization
- Efficient database queries
- Minimal external dependencies
- Optimized CSS and JavaScript
- Caching strategies

## 📱 Mobile Features

- **Touch-optimized navigation**
- **Responsive tables** with horizontal scroll
- **Mobile-friendly forms**
- **Adaptive card layouts**
- **Gesture support**

## 🔒 Security Implementation

### Authentication Security
- **Password Hashing**: Uses PHP's `password_hash()`
- **Session Management**: Secure session configuration
- **Login Protection**: Brute force prevention
- **Session Timeout**: Automatic logout

### Data Security
- **Prepared Statements**: All database queries use prepared statements
- **Input Validation**: Server-side and client-side validation
- **Output Encoding**: XSS prevention with htmlspecialchars
- **File Upload Security**: Type and size validation

### Access Control
- **Role-based Permissions**: Different access levels for different roles
- **Page Protection**: Authentication checks on all restricted pages
- **Data Isolation**: Users can only access their authorized data

## 🚀 Performance Features

### Database Optimization
- **Indexed Queries**: Proper database indexing
- **Efficient Joins**: Optimized table relationships
- **Pagination**: Large datasets split into pages
- **Caching**: Strategic data caching

### Frontend Optimization
- **Minimal Dependencies**: No external frameworks
- **Optimized CSS**: Efficient styling with minimal redundancy
- **Lazy Loading**: Images and content loaded as needed
- **Compressed Assets**: Minified CSS and JavaScript

## 📈 Reporting & Analytics

### Attendance Reports
- **Daily/Monthly/Yearly Statistics**
- **Class-wise Reports**
- **Individual Student Reports**
- **Trend Analysis**

### Academic Reports
- **Grade Distribution**
- **Subject Performance**
- **Student Progress Tracking**
- **Class Rankings**

### Export Features
- **CSV Export**: Data export for external analysis
- **Print-friendly Reports**: Optimized for printing
- **PDF Generation**: Professional report formatting

## 🎨 UI/UX Highlights

### Modern Design Elements
- **Card-based Layouts**: Clean, organized content presentation
- **Smooth Animations**: Subtle transitions and hover effects
- **Color Psychology**: Meaningful color coding for different states
- **Typography**: Readable fonts with proper hierarchy

### User Experience
- **Intuitive Navigation**: Logical menu structure
- **Quick Actions**: Easy access to common tasks
- **Feedback Systems**: Clear success/error messages
- **Progress Indicators**: Visual feedback for operations

## 🔄 Maintenance & Updates

### Regular Maintenance
- **Database Backups**: Regular data backups
- **Log Monitoring**: Error and access log review
- **Performance Monitoring**: System performance tracking
- **Security Updates**: Regular security patches

### Update Process
- **Backup First**: Always backup before updating
- **Test Environment**: Test updates in staging
- **Rollback Plan**: Have rollback strategy ready
- **Documentation**: Update documentation with changes

## 🐛 Troubleshooting

### Common Issues

#### Login Problems
- **Check Database**: Ensure database is running
- **Verify Credentials**: Use default login credentials
- **Session Issues**: Clear browser cookies
- **File Permissions**: Check file permissions

#### Upload Issues
- **Folder Permissions**: Ensure uploads folder is writable
- **PHP Settings**: Check upload_max_filesize in php.ini
- **Disk Space**: Verify sufficient disk space
- **File Limits**: Check file size restrictions

#### Performance Issues
- **Database Optimization**: Run database optimization
- **Cache Clearing**: Clear browser and server cache
- **Resource Usage**: Monitor server resource usage
- **Network Issues**: Check network connectivity

## 📞 Support

### Getting Help
- **Documentation**: Refer to this README file
- **Code Comments**: Code is well-commented for understanding
- **Error Messages**: Read error messages carefully
- **Logs**: Check server and application logs

### Best Practices
- **Regular Updates**: Keep system updated
- **Backup Regularly**: Maintain regular backups
- **Monitor Performance**: Watch system performance
- **Security Audits**: Regular security reviews

## 📄 License

This project is open-source and available under the [MIT License](LICENSE).

## 🤝 Contributing

Contributions are welcome! Please follow these guidelines:

1. **Fork** the repository
2. **Create** a feature branch
3. **Make** your changes
4. **Test** thoroughly
5. **Submit** a pull request

## 📊 System Requirements

### Minimum Requirements
- **PHP**: 7.0 or higher
- **MySQL**: 5.6 or higher
- **Web Server**: Apache or Nginx
- **RAM**: 512MB minimum
- **Storage**: 100MB minimum

### Recommended Requirements
- **PHP**: 7.4 or higher
- **MySQL**: 8.0 or higher
- **RAM**: 2GB or higher
- **Storage**: 1GB or higher
- **SSL Certificate**: For production use

## 🌐 Browser Compatibility

### Supported Browsers
- **Chrome**: 80+
- **Firefox**: 75+
- **Safari**: 13+
- **Edge**: 80+

### Mobile Browsers
- **iOS Safari**: 13+
- **Chrome Mobile**: 80+
- **Samsung Internet**: 12+

## 🚀 Future Enhancements

### Planned Features
- **Mobile App**: Native mobile application
- **Email Notifications**: Email integration
- **SMS Alerts**: SMS notification system
- **Biometric Attendance**: Fingerprint/Face recognition
- **Online Exams**: Digital examination system
- **Fee Management**: Financial module
- **Library Management**: Book tracking system
- **Inventory Management**: Resource tracking
- **Parent Portal**: Parent access module
- **API Integration**: RESTful API development

### Technology Upgrades
- **PHP 8+**: Latest PHP features
- **MySQL 8+**: Advanced database features
- **Progressive Web App**: PWA capabilities
- **Real-time Updates**: WebSocket integration
- **Cloud Deployment**: Cloud hosting options

## 📞 Contact Information

For support, questions, or contributions:

- **Email**: support@schoolmanagement.com
- **GitHub**: https://github.com/your-repo/school-management-system
- **Documentation**: https://docs.schoolmanagement.com

---

**Thank you for using the School Management System!** 🎓

This system is designed to make school administration efficient, transparent, and user-friendly. We hope it serves your educational institution well.
