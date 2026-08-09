# SIP WebRTC webphones

This deployment intentionally uses Asterisk `chan_sip`, not PJSIP. The VICIdial configuration template is `frm_webphone`; all active phones in user group `AGENTS` use protocol `SIP`, `is_webphone=Y`, and that template.

## Required path

- Agent page and the locally hosted FRC-branded VICIphone load over HTTPS.
- The browser connects to `wss://PUBLIC_FQDN:8089/ws` using SIP over WebSocket.
- `frm_webphone` enables WSS, DTLS-SRTP, ICE, AVPF, RTCP mux, symmetric NAT handling, and Opus/ulaw/alaw.
- The firewall permits TCP 8089 and UDP 10000–20000.
- Asterisk reads copied certificate/key files under `/etc/asterisk/keys`; it must not depend on traversing `/root` at runtime.

## Certificate renewal

After ACME renews the public certificate, run `scripts/sync_webrtc_cert.sh`, then `asterisk -rx 'sip reload'`. Add that command as the ACME deploy hook. The script rejects unreadable files and certificates expiring within seven days.

## Agent use

Agents keep their existing phone-login password. Log out, close old softphones using the same extension, then log in through HTTPS. Allow microphone access when the browser asks. The embedded webphone registers automatically and auto-answers VICIdial calls. Only one active device should register per extension.

The agent screen loads `config/agc/options.php`, where `webphone_call_seconds=5` gives the browser phone time to register and then automatically calls the agent conference. Agents should not need to press **Call Agent Again**. If browser permission or registration takes longer than five seconds, VICIdial may still show the recovery link; correct the browser/WSS registration problem instead of repeatedly clicking it.

## Verification

Check `sip show peer EXTENSION`, `sip show peers`, `dialplan show EXTENSION@vicidial-auto-phones`, and browser developer-console errors. The dialplan must say `Dial(SIP/EXTENSION,...)`. A WSS test must return HTTP `101 Switching Protocols`. An offline browser correctly appears UNREACHABLE; it should become reachable after login.

If registration fails, verify certificate name/expiry, TCP 8089, microphone permission, system Webphone URL, `is_webphone=Y`, the `frm_webphone` template, and that an old desk-phone registration is not competing. Do not convert these phones to PJSIP.

## VICIphone branding

VICIphone 3.0 is installed from `web/viciphone` at `https://PUBLIC_FQDN/viciphone/viciphone.php`. Its header uses `assets/logo/frc-viciphone-logo.png` at the native 232 × 42 dimensions. The repository records the upstream commit and AGPL license. After changing the logo, redeploy the directory and hard-refresh the agent browser to clear its image cache.
