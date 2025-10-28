# 🏋️ Gym Access Control System

A comprehensive Laravel-based gym access control system with OpenPath card access, Dahua face recognition, MindBody subscription management, and SkipCash payment integration.

## 🚀 Features

### 🔐 Access Control
- **OpenPath Integration**: Card-based access with Avigilon Alta webhooks
- **Dahua Face Recognition**: AI-powered facial recognition entry
- **Real-time Access Logging**: Complete audit trail of all access attempts
- **Multi-device Support**: Handles multiple entry points

### 💳 Payment & Subscriptions
- **SkipCash Integration**: Seamless payment processing
- **MindBody Sync**: Subscription management integration
- **Automated Billing**: Generate payment links for expired memberships
- **Multiple Membership Types**: Basic, Premium, VIP tiers

### 📊 Admin Dashboard
- **Real-time Analytics**: Member activity, revenue tracking
- **User Management**: Complete member profile management
- **Access Logs**: Detailed entry/exit monitoring
- **Device Management**: Monitor and configure access devices
- **Reporting**: Export access logs, generate reports

### 🛡️ Security & Middleware
- **Custom Access Middleware**: Subscription validation
- **Admin Authentication**: Secure admin panel access
- **Webhook Security**: Signature verification for external integrations
- **Session Management**: Secure user sessions

## 🛠️ Tech Stack

- **Backend**: Laravel 11, PHP 8.2+
- **Database**: SQLite (development), MySQL/PostgreSQL (production)
- **Frontend**: Bootstrap 5, Chart.js
- **Fonts**: Poppins, Orbitron (Google Fonts)
- **APIs**: OpenPath, Dahua, MindBody, SkipCash

## 📋 Prerequisites

- PHP 8.2 or higher
- Composer
- Node.js & NPM
- SQLite (dev) or MySQL/PostgreSQL (prod)

## ⚡ Quick Start

### 1. Clone & Install
```bash
git clone https://github.com/yourusername/gym-access-v3.git
cd gym-access-v3
composer install
npm install
```

### 2. Environment Setup
```bash
cp .env.example .env
php artisan key:generate
```

### 3. Configure Environment
Edit `.env` with your settings:
```env
# Database
DB_CONNECTION=sqlite
DB_DATABASE=database/database.sqlite

# OpenPath Configuration
OPENPATH_API_URL=https://api.openpath.com
OPENPATH_API_KEY=your_openpath_api_key
OPENPATH_WEBHOOK_SECRET=your_webhook_secret

# Dahua Configuration
DAHUA_API_URL=https://your-dahua-server.com
DAHUA_USERNAME=your_username
DAHUA_PASSWORD=your_password

# MindBody Configuration
MINDBODY_SOURCE_NAME=your_source_name
MINDBODY_PASSWORD=your_password
MINDBODY_SITE_ID=your_site_id

# SkipCash Configuration
SKIPCASH_API_URL=https://api.skipcash.com
SKIPCASH_API_KEY=your_api_key
SKIPCASH_MERCHANT_ID=your_merchant_id
SKIPCASH_SECRET_KEY=your_secret_key
```

### 4. Database Setup
```bash
php artisan migrate
php artisan db:seed --class=TestDataSeeder
```

### 5. Start Development Server
```bash
php artisan serve
```

Visit: http://localhost:8000

## 🔑 Admin Access

**Admin Panel**: http://localhost:8000/admin/login

**Test Credentials**:
- Username: `admin` | Password: `admin123`
- Username: `gym_admin` | Password: `gympass2024`
- Username: `super_admin` | Password: `superadmin123`

## 📡 API Endpoints

### Access Control
- `POST /api/v1/access/punch` - Record member punch in/out
- `GET /api/v1/access/check` - Check member access status
- `GET /api/v1/access/history/{userId}` - Get member access history

### Webhooks
- `POST /api/v1/webhooks/openpath` - OpenPath/Avigilon Alta webhook
- `POST /api/v1/webhooks/dahua` - Dahua face recognition webhook
- `POST /api/v1/webhooks/skipcash` - SkipCash payment webhook

### Testing
- `POST /api/v1/test/openpath-webhook` - Test OpenPath integration
- `POST /api/v1/test/dahua-integration` - Test Dahua integration

## 🧪 Testing

### Webhook Testing
Visit: http://localhost:8000/webhook-test

Test scenarios:
1. **Valid User**: Active subscription access
2. **Expired User**: Payment required flow
3. **Unknown User**: Access denied

### API Testing
```bash
# Test valid user access
curl -X POST http://localhost:8000/api/v1/test/openpath-webhook \
  -H "Content-Type: application/json" \
  -d '{"user_id": "123456", "access_status": "SUCCESS__ACCESS_GRANTED"}'
```

## 🗃️ Database Schema

### Core Tables
- **users**: Member profiles with OpenPath/Dahua IDs
- **subscriptions**: Membership plans and status
- **payments**: Payment history and SkipCash integration
- **access_logs**: Complete access audit trail

### Test Data
- 5 test users with various membership types
- 3 active subscriptions
- 11 payment records
- 46+ access log entries

## 🔧 Configuration

### Service Integration
All integrations are configured via `.env` file:
- OpenPath API credentials
- Dahua device settings
- MindBody source configuration
- SkipCash payment setup

### Middleware
- `gym.access`: Validates subscriptions before access
- `admin`: Protects admin routes

## 📈 Deployment

### Production Setup
1. Set up web server (Apache/Nginx)
2. Configure production database
3. Set production environment variables
4. Run optimizations:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
composer install --optimize-autoloader --no-dev
```

### Environment Variables
Critical production settings:
- `APP_ENV=production`
- `APP_DEBUG=false`
- Database credentials
- API keys for all services

## 🤝 Contributing

1. Fork the repository
2. Create feature branch (`git checkout -b feature/amazing-feature`)
3. Commit changes (`git commit -m 'Add amazing feature'`)
4. Push to branch (`git push origin feature/amazing-feature`)
5. Open Pull Request

## 📝 License

This project is licensed under the MIT License - see the [LICENSE](LICENSE) file for details.

## 🆘 Support

For support and questions:
- Create an issue on GitHub
- Check the documentation
- Review the test endpoints

## 🔄 Version History

- **v1.0.0** - Initial release with full integration suite
- Core access control with OpenPath, Dahua, MindBody, SkipCash
- Complete admin dashboard and reporting
- RESTful API with comprehensive webhook support

---

Built with ❤️ using Laravel 11
