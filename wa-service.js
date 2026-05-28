const { Client, LocalAuth } = require('whatsapp-web.js');
const express = require('express');
const cors = require('cors');
const qrcode = require('qrcode');

const app = express();
app.use(cors());
app.use(express.json());

const client = new Client({
    authStrategy: new LocalAuth(),
    puppeteer: {
        args: ['--no-sandbox', '--disable-setuid-sandbox', '--disable-dev-shm-usage', '--disable-gpu'],
        protocolTimeout: 120000
    }
});

let currentQR = null;
let status = 'INITIALIZING';

client.on('qr', (qr) => {
    qrcode.toDataURL(qr, (err, url) => {
        currentQR = url;
        status = 'QR_READY';
        console.log('QR Code generated. Scan it in the Admin Dashboard.');
    });
});

client.on('ready', () => {
    status = 'CONNECTED';
    currentQR = null;
    console.log('WhatsApp Client is Ready!');
});

client.on('authenticated', () => {
    console.log('Authenticated!');
});

client.on('auth_failure', () => {
    status = 'AUTH_FAILURE';
    console.log('Authentication failed.');
});

client.on('disconnected', () => {
    status = 'DISCONNECTED';
    console.log('Disconnected.');
});

// API Endpoints for PHP to consume
app.get('/status', (req, res) => {
    res.json({ status, qr: currentQR });
});

app.post('/send-message', async (req, res) => {
    const { number, message } = req.body;
    if (status !== 'CONNECTED') {
        return res.status(400).json({ success: false, message: 'WhatsApp not connected' });
    }

    try {
        const chatId = number.replace('+', '') + '@c.us';
        await client.sendMessage(chatId, message);
        res.json({ success: true });
    } catch (err) {
        res.status(500).json({ success: false, error: err.message });
    }
});

client.initialize();

const PORT = 3000;
app.listen(PORT, () => {
    console.log(`WhatsApp Service running on http://localhost:${PORT}`);
});
