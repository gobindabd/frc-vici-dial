# FRC-branded VICIphone

This directory vendors VICIphone 3.0 from `vicimikec/ViciPhone`, upstream commit
`24e98fccfa7b7079fff970e02fca5f002ac1f2cc` (AGPL-3.0). The FRC deployment
changes are deliberately small:

- `images/wp_logo.png` is the 232 × 42 FRC Broadband header logo.
- The optional access debug log is disabled to avoid logging unnecessary agent metadata.

Keep the query-parameter and settings behavior compatible with VICIdial when
updating upstream. Test SIP registration, automatic conference dialing,
auto-answer, mute and audio before deploying an update.
