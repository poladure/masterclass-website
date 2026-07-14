# Master Class Enterprise Suite

Enterprise WordPress website and claims-management portal for Master Class Claims Services Limited.

## Repository layout

- `wordpress/wp-content/themes/masterclass-enterprise` - public website theme
- `wordpress/wp-content/plugins/masterclass-claims-portal` - claims portal, permissions, SMTP, audit and documents
- `wordpress/wp-content/plugins/masterclass-demo-importer` - creates public pages and menus
- `database/schema.sql` - reference database schema
- `docs/` - architecture and implementation documentation

## Target environment

- WordPress 6.8+
- PHP 8.2+
- MySQL 8.0+ or MariaDB 10.6+
- HTTPS enabled
- PHP upload limit: 25 MB or greater

## Branches

- `main` - production-ready releases
- `develop` - integration branch
- `feature/*` - isolated features

## Local installation

1. Copy the folders under `wordpress/wp-content/` into the WordPress installation.
2. Activate **Master Class Enterprise**.
3. Activate **Master Class Claims Portal**.
4. Activate **Master Class Demo Importer**.
5. Open **Settings > Permalinks** and save once.
6. Configure SMTP under **Claims Portal > Settings > Email**.

## Default public details

- Website: https://masterclassclaims.co.ke/
- Email: info@masterclassclaims.co.ke
- Phone: +254 715 996 200
- Address: 10 Lacolline Gardens, Upperhill, Masaba Road, Nairobi
- Postal address: P.O. Box 24003, Nairobi
- Tagline: Committed to service, empathy and professional excellence.

## Security note

Do not commit SMTP passwords, hosting passwords, database credentials, API keys, private client documents, or production exports.
