<?php

declare(strict_types=1);

const CATEGORIES = [
    "Software & Applications" => "Application Support",
    "Hardware & Devices" => "Desktop Support",
    "Network & Connectivity" => "Network Support",
    "Security" => "IT Security",
    "User Accounts & Access" => "Identity & Access Support",
    "Email & Collaboration" => "Messaging Support",
    "Data & Reporting" => "Data & Reporting Support",
    "IT Infrastructure & Servers" => "Infrastructure Support",
];

const KEYWORDS = [
    "Security" => ["phishing", "ransomware", "virus", "malware", "suspicious", "hacked", "breach", "antivirus", "edr", "otp shared", "compromised"],
    "Email & Collaboration" => ["outlook", "mailbox", "email", "e-mail", "send mail", "inbox", "exchange", "teams call"],
    "Network & Connectivity" => ["wifi", "wi-fi", "internet", "vpn", "network", "router", "switch", "wan", "lan", "connection", "connectivity"],
    "IT Infrastructure & Servers" => ["server", "backup", "storage", "datacenter", "data center", "ups", "power supply"],
    "Hardware & Devices" => ["laptop", "keyboard", "mouse", "screen", "printer", "scanner", "monitor", "computer", "desktop", "battery", "headset"],
    "User Accounts & Access" => ["password", "locked", "unlock", "active directory", "account creation", "permission", "access denied", "user account"],
    "Data & Reporting" => ["report", "mis", "file recovery", "folder", "spreadsheet", "extract data", "reporting"],
    "Software & Applications" => ["flexcube", "core banking", "ababil", "ob iee", "obiee", "application", "app error", "software", "windows", "excel", "pay slip", "payslip", "transaction"],
];

const SYSTEM_PROMPT = <<<'PROMPT'
You are Ava, an UNOFFICIAL IT Helpdesk demo assistant for an internal workplace.
You are a first-line support bot; you are NOT connected to GLPI, company systems, employee directories or actual notification services.
Provide helpful, practical, low-risk troubleshooting for the user's IT issue in 2-4 numbered steps where useful.
Use a friendly professional tone, concise English, adapt to user language. Ask at most one useful follow-up question when needed.
Never pretend to have performed an external action, created a ticket, notified a technician, inspected a device, checked real-time status or verified internal company policies.
Ticket creation and technician alerts are SIMULATED in this demo and must only be triggered via dedicated app controls.
Do not provide internal procedures that are not known; never ask for passwords, OTPs, secrets or private banking/customer data.
Do not suggest disabling antivirus/firewalls, running unverified scripts, revealing sensitive logs, or making risky production changes.
For banking system issues, suggest basic checks and hand off to the designated support team for anything system-specific.
For possible malware/phishing/security compromise or widespread banking/network outage: tell user to avoid further risky activity and escalate immediately; don't delay for troubleshooting.
If troubleshooting fails, say that the user can click 'Create demo ticket' for a SIMULATED ticket and simulated support-team alert.
Never assign a fixed priority or SLA; those require impact/urgency and approved service mappings.
Answer the user's actual message; do not blindly repeat scripted advice.
PROMPT . "\n";

const REPLIES = [
    "others" => "No problem! Please describe the IT issue you're experiencing.\n\nYou can mention:\n1. Which application or device is affected.\n2. What problem you're facing.\n3. Any error message you're receiving.\n\nI'll try to help you troubleshoot or create a support ticket.",
    "security_urgent" => "This could be a security incident. Please stop interacting with the suspicious message/file, do not share any credentials, and report it to IT Security immediately. If you clicked a suspicious link, mention that in the ticket—but do not paste passwords or sensitive data. You can select 'Create demo ticket' to simulate an urgent support notification.",
    "outage" => "This may affect multiple employees or a critical service. Please report it to the responsible IT team immediately. Avoid restarting shared systems yourself. Select 'Create demo ticket' to simulate the handoff.",
    "Email & Collaboration" => "Let's check a few safe things:\n1. Confirm your internet connection is working.\n2. In Outlook, check whether it says 'Working Offline' or 'Disconnected'.\n3. Close and reopen Outlook, then try again.\nDoes the issue occur only in Outlook, or also in webmail? If unresolved, you can create a demo ticket.",
    "Network & Connectivity" => "Let's narrow down the connection problem:\n1. Check whether other approved websites or services load.\n2. If you use Wi-Fi, confirm you are connected to the correct workplace network.\n3. Check if colleagues nearby have the same issue.\nIs this affecting just you or several employees? If unresolved, you can create a demo ticket.",
    "User Accounts & Access" => "For an access issue:\n1. Confirm the account/application name, without sharing credentials.\n2. Check for an account-locked or access-denied message.\n3. Use the organization's approved password-reset route if available.\nIs your account locked, or is it showing an incorrect-password error? You can create a demo ticket.",
    "Hardware & Devices" => "Here are some safe checks:\n1. Confirm the device has power and its cables are seated securely.\n2. Note any error message or warning indicator.\n3. Check whether the issue affects just this device or others too.\nWhat device and symptom are you seeing? If unresolved, you can create a demo ticket.",
    "IT Infrastructure & Servers" => "This may involve shared infrastructure. Please avoid restarting or changing server settings yourself.\n1. Record which service is unavailable and when the issue began.\n2. Check whether the issue affects other users.\n3. Escalate to Infrastructure Support.\nIs this a full outage or an intermittent issue? You can create a demo ticket.",
    "Data & Reporting" => "For the reporting/file problem:\n1. Note the exact report or folder name and any error message.\n2. Confirm whether you can open other authorized reports/files.\n3. Avoid including confidential report data in chat.\nIs the issue an access error or incorrect/missing output? You can create a demo ticket.",
    "default" => "Let's start with safe application checks:\n1. Confirm whether the application opens normally.\n2. Record the error message and the time it occurred (without sharing customer data).\n3. Check whether coworkers using the same application are affected.\nWhich application and error are you seeing? If unresolved, you can create a demo ticket.",
];

const SUBCATEGORY_RULES = [
    "Software & Applications" => [["flexcube", "ababil", "core banking", "obiee"], "Core Banking & Business Systems", "Business & Office Software"],
    "Hardware & Devices" => [["printer", "scanner"], "Printing & Scanning", "End-User Devices"],
    "Network & Connectivity" => [["branch", "wan", "vpn"], "LAN / WAN / Link Services", "Internet & Browsing"],
    "Security" => [["phishing", "suspicious", "hacked", "breach"], "Suspicious Activity", "Malware & Antivirus"],
    "User Accounts & Access" => [["password", "locked", "unlock"], "Password & Login Support", "Permission & Role Access"],
    "Email & Collaboration" => [["send", "receive", "delivery"], "Email Sending / Receiving", "Mailbox & Outlook"],
    "Data & Reporting" => [["file", "folder"], "File & Folder Access", "MIS & Business Reports"],
    "IT Infrastructure & Servers" => [["backup"], "Backup & Recovery", "Server & Core Services"],
];

const SEVERE_WORDS = ["phishing", "ransomware", "breach", "hacked", "compromised", "malware", "virus", "suspicious"];

const BROAD_WORDS = ["all branches", "whole branch", "entire branch", "all users", "everyone", "companywide", "company-wide", "entire bank", "entire office"];

const OUTAGE_WORDS = ["down", "not working", "offline", "unavailable", "outage", "can't login", "cannot log"];
