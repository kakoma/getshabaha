# Shabaha - Interledger Learning Incentives

Convert learning into earning with Shabaha! Students earn points as they learn, and funders can sponsor their education with instant payouts via Interledger.

## Features

- **Automatic Point Awards**: Students earn Shabaha Points through GamiPress as they complete lessons, topics, quizzes, and courses
- **Flexible Funding Pools**: Funders can sponsor courses with custom conversion rates
- **Milestone-Based Payouts**: Define when students can cash out (e.g., 500 points, 1500 points, 3000 points)
- **Instant Payments**: Powered by Interledger Open Payments API for real-time cross-border payments
- **No Intermediaries**: Direct payments from funders to students
- **Multi-Currency Support**: Works with any currency via Interledger

## Requirements

- WordPress 5.8+
- PHP 7.4+
- LearnDash LMS
- GamiPress
- Interledger wallet addresses for funders and students

## Installation

1. Upload the plugin files to `/wp-content/plugins/get-shabaha/`
2. Activate LearnDash and GamiPress first
3. Activate the Shabaha plugin
4. Go to Shabaha > Settings to configure

## Quick Start

1. **Configure GamiPress**: Create "Shabaha Points" point type and set up automatic awards
2. **Add Funders**: Go to Shabaha > Funders and add funder wallet details
3. **Create Funding Pool**: Go to Shabaha > Funding Pools to fund a course
4. **Set Milestones**: Define when students can convert points to money
5. **Students Learn**: They automatically earn points and get paid at milestones!

## How It Works
```
Student completes lesson → GamiPress awards points → Student reaches milestone → 
Shabaha triggers Interledger payment → Money sent to student wallet
```

## Built For

Interledger Hackathon Mexico City 2025
Kanzu Code Foundation