# security.txt for Bludit

Publishes `/.well-known/security.txt` ([RFC 9116](https://www.rfc-editor.org/rfc/rfc9116)) on your [Bludit](https://www.bludit.com) site, so security researchers know how to report a vulnerability.

- Set the contact and the other fields in the admin panel, no files to edit
- Plain e-mail addresses are turned into `mailto:` links
- Adds `Expires` and, on HTTPS sites, `Canonical`
- Warns you 30 days before the file expires
- Also answers at `/security.txt`
- No external requests, no database

Tested with Bludit 3.22 and PHP 8.3.

## Install

1. Download the latest release and copy the `security-txt` folder into `bl-plugins/`.
2. In the admin panel open **Plugins** and activate **security.txt**.
3. Open its settings, add a contact and save.

If `/.well-known/security.txt` returns 404, your web server is not passing the `/.well-known/` folder to Bludit, or a real file with that name already exists.

## Example output

```
Contact: mailto:security@example.com
Expires: 2027-12-10T23:59:59Z
Preferred-Languages: en, lt
Policy: https://example.com/security-policy
Canonical: https://example.com/.well-known/security.txt
```

## Author

Made by Justas at [kokybiskasvetaine.lt](https://kokybiskasvetaine.lt/), a web development service in Lithuania.

MIT license.
