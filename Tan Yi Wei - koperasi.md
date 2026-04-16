# School Cooperative Management System
## 学校合作社管理系统

---

## (a) Application Name / 应用名称

**School Cooperative Management System**  
学校合作社管理系统

---

## (b) Objective of the Application / 应用目标

The School Cooperative Management System is a comprehensive web-based ERP/POS (Enterprise Resource Planning / Point of Sale) solution designed specifically for managing the daily operations of a school cooperative. The primary objective of this application is to:

1. **Digitalize Cooperative Operations**: Transform traditional manual record-keeping and sales processes into an efficient, automated digital system that reduces human error and increases operational efficiency.

2. **Streamline Sales and Inventory Management**: Provide a centralized platform for managing product inventory, tracking stock levels, processing sales transactions, and generating real-time financial reports.

3. **Enhance Financial Transparency**: Enable administrators and authorized staff to monitor revenue, track daily transactions, and analyze sales performance through comprehensive dashboards and reporting tools.

4. **Implement Role-Based Access Control**: Ensure data security and operational integrity by restricting access to sensitive financial information and administrative functions based on user roles (Administrator, Teacher, and Student).

5. **Support Multi-User Collaboration**: Allow multiple users with different permission levels to work simultaneously, with students assisting in sales operations while administrators and teachers manage inventory and financial oversight.

---

## (c) Functionality of the Application / 应用功能

The School Cooperative Management System provides the following core functionalities:

### 1. **User Authentication and Role Management**
   - Secure login system with password hashing
   - Three distinct user roles: **Administrator**, **Teacher**, and **Student**
   - Role-based access control (RBAC) that restricts access to specific features based on user permissions
   - Protected administrator accounts that cannot be deleted
   - User management interface for creating and managing user accounts

### 2. **Product Management**
   - **Product Catalog**: Create, view, update, and manage product information including:
     - Product code (e.g., P001, P002)
     - Product name and description
     - Pricing information
     - Stock quantity and low stock threshold
     - Product images
   - **Product Search**: Search products by code or name
   - **Product Sorting**: Products are automatically sorted by product code for easy navigation
   - **Soft Delete**: Products can be deactivated without permanent deletion

### 3. **Inventory Management**
   - **Real-time Stock Tracking**: Monitor current stock levels for all products
   - **Low Stock Alerts**: Automatic notifications when product quantities fall below predefined thresholds
   - **Automatic Stock Updates**: Inventory is automatically decremented when sales are processed
   - **Stock Reports**: View low stock products on the dashboard

### 4. **Point of Sale (POS) System**
   - **Barcode/Product Code Scanning**: Quick product lookup by scanning barcodes or entering product codes
   - **Product Search**: Real-time product search functionality for POS operations
   - **Shopping Cart Management**: Add, remove, and modify items in the shopping cart
   - **Multiple Payment Methods**: Support for cash and bank transfer payments
   - **Change Calculation**: Automatic calculation of change for cash transactions
   - **Transaction Processing**: Complete sales transactions with automatic inventory updates
   - **Receipt Generation**: Print or view detailed sales receipts

### 5. **Sales and Transaction Management**
   - **Transaction Recording**: Record all sales with timestamps, cashier information, and payment details
   - **Invoice Generation**: Automatic generation of unique invoice numbers for each transaction
   - **Transaction History**: Maintain complete records of all sales transactions
   - **Student Association**: Link sales to specific students (optional)

### 6. **Financial Reporting and Analytics**
   - **Dashboard Overview**: Real-time display of key performance indicators:
     - Total number of active products
     - Today's revenue (RM)
     - Today's transaction count
   - **Financial Reports**: Generate reports with multiple time periods:
     - Daily sales reports
     - Monthly revenue summaries
     - Yearly financial overviews
   - **Sales Analytics**: 
     - Revenue trends with visual charts
     - Average transaction values
     - Best-selling products analysis
   - **Access Control**: Financial information is restricted to Administrators and Teachers only

### 7. **Role-Specific Access Control**
   - **Administrator**: Full system access including:
     - User management
     - Product creation, editing, and deletion
     - Financial reports and analytics
     - Dashboard access
   - **Teacher**: Access to:
     - Product viewing (read-only)
     - Sales/POS operations
     - Dashboard (with financial information)
     - Receipt printing
   - **Student**: Limited access for sales assistance:
     - Product viewing (read-only, no editing)
     - Sales/POS operations
     - Receipt viewing/printing
     - **Restricted from**: Financial reports, product management, and dashboard financial data

### 8. **Technical Features**
   - **Database-Driven**: MySQL database for reliable data storage
   - **Responsive Design**: Web-based interface accessible from any device with a browser
   - **Session Management**: Secure session handling for user authentication
   - **Error Handling**: Comprehensive error handling and logging
   - **Image Upload**: Support for product image uploads with file validation
   - **API Integration**: RESTful API endpoints for product search functionality

---

## Technology Stack / 技术栈

- **Backend**: PHP (Object-Oriented Programming)
- **Database**: MySQL
- **Frontend**: HTML5, CSS3, JavaScript
- **Architecture**: MVC-like structure with core, models, and public directories
- **Security**: Password hashing, session management, role-based access control

---

## System Requirements / 系统要求

- PHP 7.4 or higher (compatible with PHP 5.6+ with modifications)
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- PDO MySQL extension enabled

---

*Document prepared for: Tan Yi Wei*  
*Application: School Cooperative Management System (Koperasi)*
