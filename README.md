# Doko Ina Mafita

A web app for a youth-driven community group in Doko town, Jigawa State. Members can send suggestions and complaints to the Chairman and see the reply, in English or Hausa.

I built it so that a member's message does not get lost in a busy group chat.

![Home page](doko-home.png)

## On a phone

Most of our members use phones, so I designed for small screens first.

![Home, FAQ and member dashboard](doko-mobile.png)

## Getting to know us

![About and Contact sections](doko-sections.png)

![Organisation profile](doko-profile.png)

## What members can do

- Register, log in and reset a forgotten password
- Send a suggestion or complaint and follow the reply
- Get notifications
- Switch between English and Hausa, light and dark mode
- Read and search the FAQ
- Create a membership card
- Add the site to their home screen

## What the Chairman can do

- Read and reply to messages
- Manage the FAQ in both languages

## Built with

PHP (mysqli), MySQL, HTML, CSS and JavaScript, as a Progressive Web App. Email goes through PHPMailer.

## Run it locally

1. Copy the project into your XAMPP `htdocs` folder.
2. Import `database.sql` in phpMyAdmin, then `migration.sql`.
3. Copy `.env.example` to `.env` and fill in your database details. Add SMTP details if you want emails.
4. Open the project in your browser.

After creating the first Chairman account, delete `setup_chairman.php`.

## Security

- Passwords are hashed and database queries use prepared statements
- Forms are protected against CSRF
- Password reset links expire and work once
- Secrets stay in `.env`, which is never committed

The screenshots use test accounts, not real members.

**Usaini Uba**
