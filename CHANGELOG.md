# Changelog

All notable changes to `capell-app/address` will be documented in this file.

## Unreleased

- **Copy** on an address or a country works again. It ended in a server error before its form opened. The copy belongs to no site, starts without the original's map position and legal hold, and names the person who made it. **Copy** on an address is offered to people who see every address, and never on a deleted row.
- Bounded every outbound geocoding request with a configurable connect and total timeout, and treat a provider failure as a geocoding miss.
- Prepared package metadata and documentation for ongoing Capell 0.0.x package work.
