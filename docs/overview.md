# Address

<!-- prettier-ignore-start -->

If you run more than one site from the same admin, the same office address tends to get typed more than once, a little differently each time. This gives you one list of postal addresses and countries to pick from, and each site chooses its address from that list in its own settings.

If you build pages with Layout Builder, a **Contact details** block prints the address of the site the page belongs to. The phone number and email address from the site's settings can stand below it. There is no map and no postcode lookup.

Each site keeps its own copy of the address it picks. When two of your sites share an office and one of them moves, edit the address from that site's settings, and the other site's address stays as it was. If both move, you change both. A health check tells you when an address is in the list twice for the same site, or has no enabled country.

Capell has no built-in list of countries. You upload one as a CSV file (a simple spreadsheet format) of country names and their two- and three-letter codes, or add a country by hand. Before anything is saved, you see what the upload would add or switch off.

## What it does

Address provides Capell's shared Country reference list and structured postal Address records. Sites and other packages can point to those records instead of keeping separate copies of the same location fields.

## Setup and country data

Install Address and run its migrations before a package that depends on Address. The package installer also publishes the country-flag assets used by the admin. It does not populate a country dataset automatically.

Open **Settings > Addresses > Countries** to add countries manually, or import a controlled ISO dataset with `capell:address-countries-import path/to/countries.json`. JSON and CSV are supported. Run with `--dry-run` first. `--restore` includes soft-deleted matches; `--disable-missing` disables every currently enabled country absent from the supplied dataset, so use that option only with a complete authoritative list.

Country records are installation-wide reference data rather than site-owned records. Disabling or deleting a country can make existing addresses fail the Address data-quality diagnostic, so review dependent records before changing the reference list.

## Manage addresses

Open **Settings > Addresses > All addresses** to create, edit, replicate, soft-delete, restore, or force-delete records according to your Address permissions. Copying an address also needs access to every site, because the copy belongs to none until a site uses it. An address includes a display name, postal fields, country, enabled state, and default flag. The package does not call an external validation or geocoding service when you save through this screen.

Address queries are restricted for non-global administrators to records used by their assigned sites, and addresses they made that no site uses yet. An administrator with no assigned sites sees none. Global administrators can see all records. Country access uses separate Country permissions and is not site-scoped.

The Site editor also provides an address picker. A saved site relationship is treated as ownership: an unowned address is claimed by the first site that uses it, and attaching an address already owned by another site creates a copy and updates the new site's relationship. Editing a shared address through a picker can also clone it before applying changes. This prevents one site's edit from silently changing another site's postal details. The copy each site keeps is not counted as a duplicate.

The address list can be searched by name, street, town, postcode and country, and names the site that uses each address. Deleting an address names the site that uses it. That site then shows no address, and its settings ask for another one the next time they are saved.

## Print an address on a page

With [Layout Builder](https://github.com/capell-app/layout-builder) installed, open a page, choose **Edit with blocks** above its content, then **Add content block** and **Contact details**. The block prints the address chosen in the settings of the site the page belongs to, in the line order of its country, then the phone number and email address from the same settings. Each of these two can be switched off in the block, and a heading is optional. The name of an address is a label for editors and is never printed. An address whose **Status** is off, or that was deleted, is not printed, and a block with nothing to print stays empty. Pages stored before a change are made again.

Before force-deleting an address, check the Sites count and any consuming package relationships. The package protects site edits through copy-on-write, but it cannot infer every relationship created by another package.

## Quality checks and optional geocoding

Diagnostics checks that the tables exist, every address uses an enabled country, stored coordinates are valid, and no address is in the list twice for the same site. Missing coordinates are counted but do not by themselves fail the data-quality check. Validation and geocoding providers are optional extension points; having none configured is not an error.

If an integration has registered an available geocoding provider, run `capell:address-geocode-normalize --dry-run` to preview a batch. Use `--limit=100` to bound it or `--provider=provider-key` to choose one provider. Without an available provider the command scans safely and writes nothing. A successful run stores latitude, longitude, provider key, confidence, and geocoded time in encrypted address metadata. The command is synchronous, is not scheduled, and has no automatic retry; use small batches and review provider failures before rerunning. Each outbound request is limited by `CAPELL_ADDRESS_GEOCODING_CONNECT_TIMEOUT` (default 3 seconds) and `CAPELL_ADDRESS_GEOCODING_TIMEOUT` (default 5 seconds); a provider that times out is skipped for that address and the address is left unchanged.

The core Address package exposes validation-provider contracts to integrations, but it does not provide a batch validation command or automatically normalise postal fields from those providers.

## Privacy and data lifecycle

Address name, street, city, region, postal code, and metadata are encrypted at rest. Deterministic HMAC indexes of the first address line and postal code support exact duplicate lookup. The indexes are keyed with `CAPELL_ADDRESS_BLIND_INDEX_KEY` (`capell-address.blind_index_key`) and use `APP_KEY` only when that is unset. Encrypted values always depend on `APP_KEY`. After changing the blind index key, run `capell:address-blind-index-rehash` to recompute the indexes. Country names and codes, ownership IDs, enabled/default flags, timestamps, and user stamps are not encrypted. Treat coordinates as precise location data and protect database, backup, and admin access.

When Privacy Centre is present, Address contributes export and erasure only for a **Site** subject: it exports active and retained soft-deleted addresses whose `site_id` matches that site and permanently erases those owned records on erasure. It does not guess that an address belongs to a person because an order, booking, attendee, or customer references it. The consuming package must export or erase that relationship, and must detach rather than delete a record still needed by another subject or legal record. Country reference data is never part of subject erasure.

Cleanup is opt-in: applications can schedule `PruneAddressPrivacyDataAction` with their selected positive retention period to purge expired soft-deleted addresses. Dry runs report candidates; addresses with `meta.legal_hold` are retained. There is no automatic package schedule. External geocoding providers may have their own request-data retention terms. Capell ships no geocoding HTTP provider. A provider that you or a package add sends the address text to a third party, which is a disclosure of personal data. You decide and record the lawful basis, and you tell the people concerned, before you enable a provider. Capell does not choose the basis for you. The command `capell:address-geocode-normalize` is opt-in and does nothing until a provider is registered and the command is run.

---

For how to use Address, see the [admin guide](admin-guide.md).
For developers: see the [README](../README.md).

<!-- prettier-ignore-end -->
