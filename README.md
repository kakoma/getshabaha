# Shabaha - Interledger Learning Incentives

Convert learning into earning with Shabaha! Students earn points as they learn, and funders can sponsor their education with instant payouts via Interledger.

## 🎯 Overview

Shabaha bridges education and cryptocurrency payments by rewarding students with real money as they progress through their learning journey. Built on Interledger's Open Payments API, it enables direct, instant cross-border payments from funders to students based on learning achievements.

## ✨ Features

- **Automatic Point Awards**: Students earn Shabaha Points through GamiPress as they complete lessons, topics, quizzes, and courses
- **Funder Authorization Flow**: Each payment requires explicit funder approval for security and transparency
- **Milestone-Based Payouts**: Define when students can cash out (e.g., 500 points, 1500 points, 3000 points)
- **Instant Payments**: Powered by Interledger Open Payments API for real-time cross-border payments
- **Direct Transfers**: No intermediaries - money flows directly from funders to students
- **Multi-Currency Support**: Works with any currency supported by Interledger wallet providers
- **Transaction Tracking**: Complete audit trail of all point conversions and payments

## 📋 Requirements

### WordPress Stack
- WordPress 5.8+
- PHP 7.4+
- MySQL 5.7+
- LearnDash LMS plugin
- GamiPress plugin

### Service Stack
- Node.js 18+
- npm or yarn

### Interledger Requirements
- Interledger wallet addresses for funders (with payment pointers)
- Interledger wallet addresses for students
- Wallet provider that supports Open Payments API (e.g., Rafiki, Fynbos)

## 🚀 Installation

### Part 1: WordPress Plugin Setup

1. **Install Required Plugins**
   ```bash
   # Install LearnDash and GamiPress from WordPress plugin directory
   # Or upload the provided zip files
   ```

2. **Install Shabaha Plugin**
   ```bash
   # Upload shabaha-plugin.zip to WordPress
   # Or extract to /wp-content/plugins/get-shabaha/
   ```

3. **Import Course**
   ```bash
   # Go to LearnDash LMS > Courses > Import/Export
   # Import the course.zip file from the repo
   ```

4. **Activate Plugins** (in this order)
   - LearnDash LMS
   - GamiPress
   - Shabaha (Get Shabaha)

### Part 2: Open Payments Service Setup

1. **Clone the Service Repository**
   ```bash
   git clone https://github.com/kakoma/getshabaha-openpayments-service.git
   cd getshabaha-openpayments-service
   ```

2. **Install Dependencies**
   ```bash
   npm install
   ```

3. **Configure Environment**
   ```bash
   cp .env.example .env
   ```
   
   Edit `.env` with your settings:
   ```env
   PORT=3000
   WORDPRESS_BASE_URL=http://your-wordpress-site.com
   SERVICE_URL=http://localhost:3000
   
   # Your Interledger Wallet Details
   CLIENT_WALLET_ADDRESS=https://your-wallet-provider.com/your-wallet
   KEY_ID=your-key-id
   PRIVATE_KEY_PATH=./private-key.pem
   SENDING_WALLET_ADDRESS=https://funder-wallet.com/funder-payment-pointer
   ```

4. **Add Your Private Key**
   ```bash
   # Place your Interledger private key in the root directory
   cp /path/to/your/private-key.pem ./private-key.pem
   ```

5. **Start the Service**
   ```bash
   npm start
   ```

   You should see:
   ```
   🚀 Open Payments service running on http://localhost:3000
   ```

## ⚙️ Configuration

### 1. Configure GamiPress Points

1. Go to **GamiPress > Points Types**
2. Create a new point type called "Shabaha Points"
3. Set up automatic awards:
   - **LearnDash > Complete Lesson**: Award 10 points
   - **LearnDash > Complete Topic**: Award 15 points
   - **LearnDash > Pass Quiz**: Award 25 points
   - **LearnDash > Complete Course**: Award 100 points

### 2. Configure Shabaha Settings

1. Go to **Shabaha > Settings**
2. Enter your Open Payments Service URL: `http://localhost:3000`
3. Configure conversion milestones:
   - 500 points = $5.00
   - 1500 points = $15.00
   - 3000 points = $30.00
4. Save settings

### 3. Add Funders

1. Go to **Shabaha > Funders**
2. Click "Add New Funder"
3. Enter funder details:
   - Name: Organization name
   - Wallet Address: Interledger payment pointer
   - Email: Contact email
   - Status: Active
4. Save funder

### 4. Create Funding Pools

1. Go to **Shabaha > Funding Pools**
2. Click "Create New Pool"
3. Configure:
   - Select Course
   - Select Funder
   - Set total funding amount
   - Define conversion rate (e.g., 100 points = $1.00)
4. Click "Create Pool"
5. **Authorize the pool** via the Interledger authorization URL

## 🔄 How It Works

### Payment Flow

```
1. Student completes lesson 
   ↓
2. GamiPress awards Shabaha Points
   ↓
3. Student reaches milestone (e.g., 500 points)
   ↓
4. Student clicks "Claim Rewards"
   ↓
5. WordPress calls Open Payments Service
   ↓
6. Service creates payment and returns authorization URL
   ↓
7. Funder receives notification and authorizes payment
   ↓
8. Interledger redirects to callback
   ↓
9. Service completes payment automatically
   ↓
10. Money arrives in student's wallet ✅
```

### Technical Flow

**Create Payment** (`POST /kanzu/create-payment`):
- Creates incoming payment for student
- Creates quote for payment amount
- Requests interactive outgoing payment grant
- Returns authorization URL

**Complete Payment** (`GET /kanzu/payment-callback`):
- Receives authorization confirmation
- Finalizes grant with interact_ref
- Creates outgoing payment
- Transfers funds

## 📁 Project Structure

```
WordPress Plugin (this repo):
├── get-shabaha/
│   ├── includes/
│   │   ├── class-conversion-engine.php  # Payment processing
│   │   ├── class-database.php           # Transaction tracking
│   │   └── class-admin.php              # Admin interface
│   └── get-shabaha.php                  # Main plugin file

Open Payments Service (separate repo):
├── server.js          # Express server
├── disbursement.js    # Payment creation logic (unused in final version)
├── fund-wallet.js     # Pool funding (optional)
└── grants.json        # Grant storage (legacy)
```

## 🐛 Troubleshooting

### Service Won't Start
```bash
# Check if port 3000 is already in use
lsof -i :3000

# Kill the process if needed
kill -9 <PID>

# Or use a different port
PORT=3001 npm start
```

### "Grant cannot be polled" Error
- Each payment grant is single-use
- If this occurs, student needs to initiate a new claim
- Check that `pending-payments.json` doesn't have stale data

### Payments Not Completing
1. Verify the callback URL is accessible: `http://localhost:3000/kanzu/payment-callback`
2. Check that `WORDPRESS_BASE_URL` and `SERVICE_URL` are correct in `.env`
3. Review service logs for detailed error messages
4. Ensure funder wallet has sufficient balance

### WordPress Can't Reach Service
- If using localhost, ensure both WordPress and service are on the same machine
- For production, use public URLs and update `.env` accordingly
- Check firewall settings allow connections to port 3000

## 🔐 Security Notes

- Keep your Interledger private key (`private-key.pem`) secure and never commit it
- Use environment variables for sensitive configuration
- Each payment requires explicit funder authorization
- All transactions are logged for audit purposes

## 🛠️ Development

### Running in Development
```bash
# WordPress
# Use MAMP/XAMPP/Local WP

# Service
npm run dev  # If you add nodemon
```

### Testing Payments
1. Create a test student account
2. Complete lessons to earn points
3. Reach a milestone and claim rewards
4. Authorize payment as funder
5. Verify funds arrive in student wallet

## 📦 Repository Structure

```
Main Repo (WordPress Plugin):
- /get-shabaha/           # WordPress plugin code
- /zips/                  # Installable zip files
  - shabaha-plugin.zip
  - learndash-export.zip
  - course.zip

Service Repo:
https://github.com/kakoma/getshabaha-openpayments-service
```

## 🏆 Built For

**Interledger Hackathon Mexico City 2025**

**Team Kanzu Code Foundation**

## 📄 License

MIT License - See LICENSE file for details

## 🤝 Contributing

This is a hackathon project. Improvements welcome via issues and pull requests!

## 📞 Support

For questions or issues:
- Open an issue on GitHub
 
---

**Note**: This is a hackathon MVP using a simplified "one grant per payment" model. Each student payment requires individual funder authorization. Future versions will implement pooled authorization for batch payments.