// Run inside the existing Rasendo website container. Never return credentials or message contents.
const recipient = 'nils.truyts@gmail.com';
const sender = 'sander@rasendo.be';
const inbox = 'https://nilstruyts.be/beheer/berichten';
const testMessage = 'Dit is een technische controle van het contactformulier op nilstruyts.be via Rasendo. Er is geen nieuwe aanvraag. Je hoeft niets te doen.';

function escapeHtml(text) {
    return text.replaceAll('&', '&amp;').replaceAll('<', '&lt;').replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;').replaceAll("'", '&#39;');
}

// Style the optional opening lines written by ContactController. Like the rest
// of the message, these are visitor text, never headers or link targets.
function contactDetails(message) {
    const [opening, ...body] = message.split('\n\n');
    const preferences = opening.match(/^(?:Dienst: ([^\n]{1,120})(?:\n|$))?(?:Voorkeursdatum: (\d{2}\/\d{2}\/\d{4}))?$/u);
    if (!body.length || !preferences || (!preferences[1] && !preferences[2])) return { message };

    return { service: preferences[1], date: preferences[2], message: body.join('\n\n') };
}

function htmlMail({ name, reply, message, service, date, reference, test }) {
    const email = test ? '' : escapeHtml(reply);
    const mailto = test ? '' : 'mailto:' + escapeHtml(encodeURIComponent(reply).replace('%40', '@'));
    const title = test ? 'Testbericht' : 'Nieuwe aanvraag';
    const preference = (label, value) => value ? `
        <td class="preference" valign="top" style="padding:14px 18px;font-size:16px;line-height:23px;font-weight:bold;color:#122844">
            <div style="font-size:13px;font-weight:normal;color:#4b617a;margin-bottom:2px">${label}</div>
            ${escapeHtml(value)}
        </td>` : '';

    return `<!doctype html>
<html lang="nl-BE">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>${title} via nilstruyts.be</title>
<style>
@media screen and (max-width:520px) {
    .outer {padding:0!important}
    .panel {border-radius:0!important}
    .pad {padding:24px 20px!important}
    .headline {font-size:30px!important;line-height:36px!important}
    .preference {display:block!important;padding:10px 15px!important}
    .actions a {display:block!important;margin:0!important;text-align:center}
    .actions a + a {padding-top:18px!important}
}
</style>
</head>
<body style="margin:0;padding:0;background:#edf2f7;font-family:Arial,Helvetica,sans-serif;color:#142235">
<div style="display:none;max-height:0;overflow:hidden;mso-hide:all">${test ? 'Controle van de mailverbinding via Rasendo.' : 'Bekijk het bericht en antwoord rechtstreeks aan de aanvrager.'}</div>
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#edf2f7">
<tr><td class="outer" align="center" style="padding:32px 12px">
<!--[if mso]><table role="presentation" width="600" cellspacing="0" cellpadding="0"><tr><td><![endif]-->
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" bgcolor="#ffffff" class="panel"
       style="width:100%;max-width:600px;table-layout:fixed;border-radius:12px;overflow:hidden;text-align:left;font-family:Arial,Helvetica,sans-serif">
<tr><td class="pad" bgcolor="#101c29" style="padding:28px 36px 32px;background-image:linear-gradient(115deg,#0d1014,#122c45);border-top:4px solid #1290ff">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr><td style="font-size:19px;font-weight:bold;letter-spacing:-.6px;color:#ffffff">Nils Truyts</td>
        <td align="right" style="font:12px 'Courier New',monospace;color:#b6cce2">${reference}</td></tr>
    </table>
    <div style="margin:30px 0 8px;color:#69baff;font-size:11px;font-weight:bold;letter-spacing:1.6px;line-height:18px">NILSTRUYTS.BE &nbsp;/&nbsp; CONTACT</div>
    <h1 class="headline" style="margin:0;font-size:38px;line-height:44px;font-weight:bold;letter-spacing:-1.6px;color:#ffffff">${title}<span style="color:#1290ff">.</span></h1>
</td></tr>
<tr><td class="pad" style="padding:32px 36px;word-break:break-word;overflow-wrap:anywhere">
    ${test ? '' : `<div style="font-size:13px;color:#52637a;margin-bottom:5px">Van</div>
    <div style="font-size:22px;font-weight:bold;line-height:29px;letter-spacing:-.45px">${escapeHtml(name)}</div>
    <a href="${mailto}" style="display:inline-block;margin-top:3px;font-size:16px;line-height:24px;color:#0065bb;text-decoration:underline;word-break:break-all">${email}</a>
    ${service || date ? `<table role="presentation" cellspacing="0" cellpadding="0" width="100%" bgcolor="#eff6ff"
        style="margin-top:24px;border-left:3px solid #1287ee;border-radius:4px;table-layout:fixed">
        <tr>${preference('Dienst', service)}${preference('Voorkeursdatum', date)}</tr>
    </table>` : ''}
    <h2 style="margin:28px 0 8px;font-size:16px;line-height:24px;color:#122844">Bericht</h2>`}
    <div style="font-size:16px;line-height:26px;color:#27394e">${escapeHtml(message).replaceAll('\n', '<br>')}</div>
    <div class="actions" style="border-top:1px solid #dae3ee;margin-top:28px;padding-top:24px;font-size:15px;line-height:22px">
        ${test ? '' : `<a href="${mailto}" style="display:inline-block;background:#006acb;border:1px solid #006acb;border-radius:6px;padding:12px 22px;margin-right:22px;color:#ffffff;text-decoration:none;font-weight:bold">Antwoorden</a>`}
        <a href="${inbox}" style="color:#005eae;font-weight:bold;text-decoration:underline">Open in beheer</a>
    </div>
    ${test ? '' : '<p style="font-size:13px;line-height:20px;color:#52637a;margin:16px 0 0">Je kunt ook rechtstreeks op deze e-mail antwoorden.</p>'}
</td></tr>
</table>
<!--[if mso]></td></tr></table><![endif]-->
</td></tr></table>
</body></html>`;
}

function mimePart(type, content) {
    const encoded = Buffer.from(content.replace(/\r?\n/g, '\r\n')).toString('base64');
    return [
        'Content-Type: text/' + type + '; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        encoded.match(/.{1,76}/g).join('\r\n'),
    ].join('\r\n');
}

export function buildMail(request) {
    if (request?.recipient !== recipient || typeof request.id !== 'string'
        || !/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i.test(request.id)) return;

    const test = request.test === true;
    const { name, message, reply_to: reply } = request;
    if (!test && (typeof name !== 'string' || !name.trim() || Array.from(name).length > 200
        || typeof message !== 'string' || !message.trim() || Array.from(message).length > 6000
        || typeof reply !== 'string' || reply.length > 254
        || !/^[A-Za-z0-9.!#$%&'*+/=?^_\x60{|}~-]+@[A-Za-z0-9.-]+$/.test(reply))) return;

    const reference = 'NT-' + request.id.slice(0, 8).toUpperCase();
    const subject = test ? '[TEST] Contactformulier nilstruyts.be' : 'Nieuwe aanvraag via nilstruyts.be [' + reference + ']';
    const author = test ? '' : name.replace(/[\r\n]+/g, ' ');
    const content = test ? testMessage : message.replace(/\r\n?/g, '\n');
    const plain = test ? testMessage : [
        subject,
        '',
        'Van ' + author + ' <' + reply + '>',
        '',
        content,
        '',
        'Antwoord rechtstreeks op deze e-mail of open de aanvraag in beheer.',
        inbox,
    ].join('\n');
    const html = htmlMail({ name: author, reply, reference, test, ...contactDetails(content) });
    const boundary = 'nils-' + request.id;
    return [
        'From: Nils Truyts via Rasendo <' + sender + '>',
        'To: ' + recipient,
        ...(test ? [] : ['Reply-To: ' + reply]),
        'Subject: ' + subject,
        'Date: ' + new Date().toUTCString(),
        'Message-ID: <nils-' + request.id + '@rasendo.be>',
        'MIME-Version: 1.0',
        'Content-Type: multipart/alternative; boundary="' + boundary + '"',
        '',
        '--' + boundary,
        mimePart('plain', plain),
        '--' + boundary,
        mimePart('html', html),
        '--' + boundary + '--',
        '',
    ].join('\r\n');
}

async function accessToken() {
    const { DatabaseSync } = await import('node:sqlite');
    const { decrypt, tokenRequest } = await import('./server/google.js');
    const db = new DatabaseSync(process.env.SQLITE_PATH || '/data/rasendo.sqlite', { readOnly: true });
    try {
        const row = db.prepare("SELECT value FROM settings WHERE key='google_refresh'").get();
        const tokens = await tokenRequest(process.env, {
            grant_type: 'refresh_token',
            refresh_token: await decrypt(row.value, process.env),
        });
        return tokens.access_token;
    } finally {
        db.close();
    }
}

async function deliver() {
    let chunks = [];
    let size = 0;
    for await (const chunk of process.stdin) {
        size += chunk.length;
        if (size > 65536) return 'failed';
        chunks.push(chunk);
    }
    const mail = buildMail(JSON.parse(Buffer.concat(chunks).toString('utf8')));
    if (!mail) return 'failed';

    let started = false;
    try {
        const token = await accessToken();
        if (!token) return 'retry';
        started = true;
        const response = await fetch('https://gmail.googleapis.com/gmail/v1/users/me/messages/send', {
            method: 'POST',
            headers: { Authorization: 'Bearer ' + token, 'Content-Type': 'application/json' },
            body: JSON.stringify({ raw: Buffer.from(mail).toString('base64url') }),
            signal: AbortSignal.timeout(12000),
            redirect: 'error',
        });
        if (response.ok) return 'accepted';
        if ([401, 403, 429].includes(response.status)) return 'retry';
        return response.status >= 500 || response.status === 408 ? 'unknown' : 'failed';
    } catch {
        // A timeout after sending could mean Gmail already accepted the message.
        return started ? 'unknown' : 'retry';
    }
}

if (import.meta.main) {
    process.stdout.write((await deliver().catch(() => 'failed')) + '\n');
}
