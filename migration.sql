-- =====================================================
-- DOKO INA MAFITA — Migration for existing installations
--
-- Run this against your EXISTING database (the one already live on
-- InfinityFree or wherever you deployed) to add the new features
-- without touching any existing data. Nothing here drops or
-- modifies existing columns/rows — it only adds new ones.
--
-- In phpMyAdmin: select your existing database, open the SQL tab,
-- paste this file's contents, and click Go.
-- =====================================================

-- ---------------------------------------------------
-- 1. Language preference for logged-in users
-- ---------------------------------------------------
ALTER TABLE users
    ADD COLUMN IF NOT EXISTS language_preference ENUM('en','ha') NOT NULL DEFAULT 'en';

-- ---------------------------------------------------
-- 2. Email delivery log (never stores SMTP credentials —
--    only records what was sent, to whom, and whether it worked)
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_email VARCHAR(150) NOT NULL,
    recipient_name VARCHAR(150) NULL,
    email_type VARCHAR(50) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    status ENUM('sent','failed') NOT NULL,
    error_message TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- 3. FAQ management (bilingual, admin-editable)
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS faqs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    question_en VARCHAR(500) NOT NULL,
    answer_en TEXT NOT NULL,
    question_ha VARCHAR(500) NOT NULL,
    answer_ha TEXT NOT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'General',
    sort_order INT NOT NULL DEFAULT 0,
    status ENUM('active','inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- 4. Password reset tokens (for the new "Forgot password" flow)
-- ---------------------------------------------------
CREATE TABLE IF NOT EXISTS password_resets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------
-- 5. Seed the 25 FAQ entries requested (English + Hausa)
--    Safe to re-run: only inserts if the faqs table is currently empty.
-- ---------------------------------------------------
INSERT INTO faqs (question_en, answer_en, question_ha, answer_ha, category, sort_order)
SELECT * FROM (SELECT
    'What is Doko Ina Mafita?' AS question_en,
    'Doko Ina Mafita is a community engagement platform that connects members of our community with the Chairman and executives, allowing everyone to submit suggestions and complaints and receive direct responses.' AS answer_en,
    'Menene Doko Ina Mafita?' AS question_ha,
    'Doko Ina Mafita dandali ne na hadin kan al\'umma wanda ke hada mambobin al\'ummarmu da Shugaba da jami\'ai, ta yadda kowa zai iya aika shawarwari da korafe-korafe ya kuma sami amsa kai tsaye.' AS answer_ha,
    'General' AS category, 1 AS sort_order
UNION ALL SELECT
    'What is the main purpose of Doko Ina Mafita?',
    'Its main purpose is to give every member a simple, transparent way to be heard, helping the leadership understand community needs and respond in an organized, trackable way.',
    'Menene babbar manufar Doko Ina Mafita?',
    'Babbar manufarta ita ce ba wa kowane mamba hanya mai sauki da bayyananniya ta ji muryarsa, domin taimaka wa shugabanci fahimtar bukatun al\'umma da amsa musu cikin tsari.',
    'General', 2
UNION ALL SELECT
    'Who can become a member?',
    'Any member of the Doko community who wishes to participate can register for a free account on the platform.',
    'Wa zai iya zama mamba?',
    'Duk wani mamba na al\'ummar Doko da yake son shiga zai iya yin rijista domin bude asusu kyauta a kan dandalin.',
    'Membership', 3
UNION ALL SELECT
    'How can I register?',
    'Click "Join Us" on the homepage, fill in your full name, email address, and a password, then submit the form. Your account is created immediately.',
    'Yaya zan yi rijista?',
    'Danna "Shiga Mu" a shafin farko, ka cika cikakken sunanka, adireshin imel, da kalmar sirri, sannan ka aika fom din. Za a kirkiri asusunka nan take.',
    'Membership', 4
UNION ALL SELECT
    'How can I login?',
    'Click "Login" on the homepage, enter the email and password you registered with, and you will be taken to your dashboard.',
    'Yaya zan shiga?',
    'Danna "Shiga" a shafin farko, ka shigar da imel da kalmar sirrin da ka yi rijista da su, za a kai ka shafinka.',
    'Membership', 5
UNION ALL SELECT
    'How can I submit a suggestion?',
    'From your Member Dashboard, choose "Suggestion" as the type in the message form, write your suggestion, and click Send.',
    'Yaya zan aika shawara?',
    'Daga Shafin Mamba, zabi "Shawara" a matsayin nau\'in sako, ka rubuta shawararka, sannan ka danna Aika.',
    'Suggestions & Complaints', 6
UNION ALL SELECT
    'How can I submit a complaint?',
    'From your Member Dashboard, choose "Complaint" as the type in the message form, describe the issue clearly, and click Send.',
    'Yaya zan aika korafi?',
    'Daga Shafin Mamba, zabi "Korafi" a matsayin nau\'in sako, ka bayyana matsalar a fili, sannan ka danna Aika.',
    'Suggestions & Complaints', 7
UNION ALL SELECT
    'What is the difference between a suggestion and a complaint?',
    'A suggestion is an idea to improve the community, while a complaint reports a specific problem or concern that needs attention. Both are reviewed by the Chairman.',
    'Menene bambanci tsakanin shawara da korafi?',
    'Shawara ra\'ayi ne na inganta al\'umma, yayin da korafi rahoto ne kan wata matsala ko damuwa da ke bukatar kulawa.',
    'Suggestions & Complaints', 8
UNION ALL SELECT
    'How will my complaint be handled?',
    'Every complaint is delivered directly to the Chairman/Admin dashboard, where it is reviewed and responded to as promptly as possible.',
    'Ta yaya za a magance korafina?',
    'Kowane korafi yana isa kai tsaye zuwa shafin Shugaba/Admin, inda ake duba shi a amsa cikin gaggawa gwargwadon iko.',
    'Suggestions & Complaints', 9
UNION ALL SELECT
    'How can I know whether my complaint has been reviewed?',
    'Your Member Dashboard shows the status of every message you have sent, including the reply once the Chairman has responded.',
    'Ta yaya zan sani ko an duba korafina?',
    'Shafin Mamba naka yana nuna matsayin kowane sako da ka aika, zai nuna amsa idan Shugaba ya amsa.',
    'Suggestions & Complaints', 10
UNION ALL SELECT
    'How will I receive a response from the Chairman/Admin?',
    'You will see the reply directly on your dashboard under your original message, and receive a notification (and email, if configured).',
    'Ta yaya zan sami amsa daga Shugaba/Admin?',
    'Za ka ga amsar kai tsaye a shafinka karkashin sakonka na farko, kuma za ka sami sanarwa da imel.',
    'Suggestions & Complaints', 11
UNION ALL SELECT
    'How long may it take to receive a response?',
    'Response times can vary depending on the volume of messages and the nature of the issue, but every submission is reviewed.',
    'Har yaushe zai dauka kafin a amsa?',
    'Lokacin amsawa na iya bambanta dangane da yawan sakonni da irin matsalar, amma ana duba kowane sako.',
    'Suggestions & Complaints', 12
UNION ALL SELECT
    'Can I submit more than one suggestion or complaint?',
    'Yes. There is no limit, you can submit as many suggestions or complaints as you need.',
    'Zan iya aika fiye da shawara ko korafi daya?',
    'E. Babu iyaka, za ka iya aika duk yawan shawarwari ko korafe-korafen da kake bukata.',
    'Suggestions & Complaints', 13
UNION ALL SELECT
    'Can I attach additional information to my complaint?',
    'The current message form accepts detailed text, please include all relevant details directly in your message.',
    'Zan iya kara karin bayani a korafina?',
    'Form din sako na yanzu yana karbar cikakken rubutu, da fatan a hada da duk wani muhimmin bayani a cikin sakonka.',
    'Suggestions & Complaints', 14
UNION ALL SELECT
    'Is my personal information protected?',
    'Yes. Your password is securely encrypted and never stored in plain text, and your information is only used to operate your account.',
    'Shin bayanaina na sirri suna da kariya?',
    'E. Ana kiyaye kalmar sirrinka ta hanyar rufaffiyar hanya, kuma ana amfani da bayananka ne kawai domin gudanar da asusunka.',
    'Privacy & Security', 15
UNION ALL SELECT
    'Who can see my submitted complaints and suggestions?',
    'Only you and the Chairman/Admin can see the content of your messages.',
    'Wa zai iya ganin korafe-korafe da shawarwarin da na aika?',
    'Kai kadai da Shugaba/Admin ne za su iya ganin abin da ke cikin sakonninka.',
    'Privacy & Security', 16
UNION ALL SELECT
    'What should I do if I forget my password?',
    'Click "Forgot your password?" on the login page and follow the instructions sent to your registered email to reset it.',
    'Me zan yi idan na manta kalmar sirri?',
    'Danna "Kun manta kalmar sirri?" a shafin shiga, sannan ka bi umarnin da za a aika zuwa imel dinka.',
    'Account', 17
UNION ALL SELECT
    'How can I contact Doko Ina Mafita?',
    'You can reach us using the contact details on the homepage, including our email address and phone number.',
    'Yaya zan tuntubi Doko Ina Mafita?',
    'Za ka iya tuntubar mu ta amfani da bayanan tuntuba a shafin farko, ciki har da adireshin imel da lambar waya.',
    'General', 18
UNION ALL SELECT
    'Can I change my profile information?',
    'You can update your profile photo directly from your dashboard at any time.',
    'Zan iya canza bayanan asusuna?',
    'Za ka iya sabunta hoton bayanan ka kai tsaye daga shafinka a kowane lokaci.',
    'Account', 19
UNION ALL SELECT
    'What should I do if I encounter a technical problem?',
    'Please contact us using the details on the homepage so we can help resolve the issue as quickly as possible.',
    'Me zan yi idan na sami matsalar fasaha?',
    'Da fatan za a tuntube mu ta bayanan da ke shafin farko domin mu taimaka warware matsalar.',
    'General', 20
UNION ALL SELECT
    'How can members contribute positively to the community?',
    'By submitting constructive suggestions, reporting genuine issues respectfully, and participating actively in community initiatives.',
    'Ta yaya mambobi za su iya bayar da gudummawa mai kyau ga al\'umma?',
    'Ta hanyar aika shawarwari masu ma\'ana, bayar da rahoton matsaloli na gaskiya cikin ladabi.',
    'Community', 21
UNION ALL SELECT
    'What type of issues should be reported?',
    'Issues affecting the community, its development, or its members, such as infrastructure concerns or organizational matters.',
    'Wane irin matsaloli ne ya kamata a bayar da rahoto akansu?',
    'Matsalolin da suka shafi al\'umma, ci gabanta, ko mambobinta, kamar damuwar ababen more rayuwa.',
    'Community', 22
UNION ALL SELECT
    'What type of information should NOT be submitted?',
    'Please avoid submitting abusive language, false information, unrelated personal disputes, or unnecessary sensitive personal data.',
    'Wane irin bayani bai kamata a aika ba?',
    'Da fatan a guji aika kalaman zagi, karairayi, husuma ta sirri da ba ta shafi al\'umma ba.',
    'Community', 23
UNION ALL SELECT
    'How does Doko Ina Mafita promote community development?',
    'By giving leadership direct, organized visibility into members\' needs and ideas, enabling faster, more informed decisions.',
    'Ta yaya Doko Ina Mafita ke karfafa ci gaban al\'umma?',
    'Ta hanyar ba wa shugabanci damar ganin bukatu da ra\'ayoyin mambobi kai tsaye cikin tsari.',
    'Community', 24
UNION ALL SELECT
    'What happens after an Admin/Chairman responds to my message?',
    'You will be notified and can view the full response on your dashboard at any time, your message stays in your history along with the reply.',
    'Me zai faru bayan Admin/Shugaba ya amsa sakona?',
    'Za a sanar da kai kuma za ka iya duba cikakkiyar amsar a shafinka a kowane lokaci.',
    'Suggestions & Complaints', 25
) AS seed_data
WHERE NOT EXISTS (SELECT 1 FROM faqs LIMIT 1);
