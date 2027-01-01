# Changelog

All notable changes to `capell-app/address` will be documented in this file.

## Unreleased

- Lists, clean-ups and links between tables find their rows through an index. Run the new migration.
- New **Contact details** block for Layout Builder. It prints the address chosen in the site's settings, in the line order of its country, with the phone number and email address if you want them. An address whose **Status** is off is not printed.
- Each site keeps its own copy of an address, and the health check no longer reports those copies as duplicates. The pencil beside **Address** in a site's settings changes the copy of that site, where it could change the address of another one.
- The address list can be searched by name, street, town, postcode and country, which found nothing before, and names the site that uses each address. Deleting an address names the site that uses it.
- The **+** beside **Country** and beside **Address** saves what you typed and chooses it. It ended in an error before. The pencil beside a country opens with its details and saves them.
- An address can be saved without a state or a postcode, since many countries have none. The field now reads **State, county or region**.
- Somebody who works on some sites only now sees an address they made before a site uses it. Saving a site several times after choosing another site's address makes one copy, where each save made one more.
- A country list saved from Excel can be imported, also when Excel separates the columns with semicolons. Every row was skipped before. A country that is switched off is no longer offered for an address; addresses that already have it keep it. Adding a country that was deleted says to restore it, where it ended in a server error.
- **Copy** on an address or a country works again. It ended in a server error before its form opened. The copy belongs to no site, starts without the original's map position and legal hold, and names the person who made it. **Copy** on an address is offered to people who see every address, and never on a deleted row.
- Bounded every outbound geocoding request with a configurable connect and total timeout, and treat a provider failure as a geocoding miss.
- Prepared package metadata and documentation for ongoing Capell 0.0.x package work.
