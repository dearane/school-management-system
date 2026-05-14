# Parent Portal System

A comprehensive parent-teacher portal built with HTML, CSS, and JavaScript. This system allows parents to monitor their children's academic progress and enables teachers to manage student information efficiently.

## Features

### Parent Portal
- **Dashboard Overview**: Quick view of attendance, grades, and recent announcements
- **Attendance Records**: View detailed attendance history with filtering options
- **Academic Grades**: Monitor student grades across different subjects and quarters
- **School Announcements**: Stay updated with the latest school news and events

### Teacher Portal
- **Dashboard Overview**: Quick access to recent activities and class statistics
- **Student Management**: Add, edit, and remove students from your class
- **Grade Management**: Post and manage student grades with detailed remarks
- **Announcement System**: Create and manage announcements for parents and students

## Design

The portal features a professional color scheme using:
- **Maroon** (#800000) - Primary branding color
- **Dark backgrounds** (#1a1a1a, #2d2d2d) - Modern, easy on the eyes
- **Yellow accents** (#ffd700) - Highlights and important elements

## File Structure

```
parent/
├── index.html          # Login page
├── parent.html         # Parent portal dashboard
├── teacher.html        # Teacher portal dashboard
├── styles.css          # Complete styling with responsive design
├── script.js           # Shared functionality and authentication
├── parent.js           # Parent-specific functionality
├── teacher.js          # Teacher-specific functionality
└── README.md           # This file
```

## Database Integration

The system is designed to work with your existing database. All data operations are handled through placeholder functions that you can replace with your actual database calls:

### Key Integration Points

1. **Authentication** (`script.js` - `simulateLogin()`):
   ```javascript
   // Replace this function with your database authentication
   async simulateLogin(username, password, role) {
       // Your database authentication logic here
   }
   ```

2. **Data Fetching** (`script.js` - `fetchData()`):
   ```javascript
   // Replace with your database fetch operations
   async fetchData(endpoint, params = {}) {
       // Your database query logic here
   }
   ```

3. **Data Operations** (`script.js`):
   - `postData()` - For creating new records
   - `updateData()` - For updating existing records
   - `deleteData()` - For removing records

### Database Endpoints to Implement

- `attendance` - Student attendance records
- `grades` - Student grades and academic records
- `announcements` - School announcements
- `students` - Student information and enrollment
- `student/current` - Current logged-in student (for parents)
- Authentication endpoints for login validation

## Getting Started

1. **Open the Login Page**:
   ```bash
   # Open index.html in your web browser
   start index.html
   ```

2. **Login Credentials**:
   - For demo purposes, any non-empty username and password will work
   - Select either "Parent" or "Teacher" role

3. **Database Integration**:
   - Replace the mock data functions with your actual database calls
   - Update the authentication logic to validate against your user database
   - Modify the data fetching functions to retrieve real data

## Customization

### Adding New Features
- Add new sections to the HTML files
- Create corresponding JavaScript functions
- Update the CSS for consistent styling

### Modifying the Color Scheme
Edit the CSS variables in `styles.css`:
```css
:root {
    --maroon-primary: #800000;
    --dark-bg: #1a1a1a;
    --yellow-primary: #ffd700;
    /* Add your custom colors here */
}
```

### Responsive Design
The portal is fully responsive and works on:
- Desktop computers
- Tablets
- Mobile devices

## Security Considerations

When implementing your database integration:

1. **Authentication**: Implement proper session management and token-based authentication
2. **Data Validation**: Validate all user inputs on both client and server side
3. **Authorization**: Ensure users can only access data they're authorized to see
4. **HTTPS**: Use HTTPS in production to protect sensitive data
5. **SQL Injection**: Use parameterized queries to prevent SQL injection attacks

## Browser Compatibility

The portal supports all modern browsers:
- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)

## Support

For questions or issues with the portal implementation, refer to the code comments or modify the functions to match your specific database structure and requirements.

---

**Note**: This system provides the frontend interface and JavaScript functionality. You'll need to implement the backend database connections and API endpoints to make it fully functional with your existing database system.
