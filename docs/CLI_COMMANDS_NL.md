# CLI Commando's

Channable Connect biedt verschillende CLI commando's voor het beheren van de extensie via de command line. Deze zijn handig voor automatisering, debugging en het uitvoeren van taken buiten cron om.

---

## Beschikbare Commando's

| Commando | Beschrijving |
|----------|--------------|
| `channable:selftest` | Voer diagnostische tests uit om configuratie te controleren |
| `channable:item:update` | Push productupdates naar Channable |
| `channable:order:simulate` | Maak een testorder aan |
| `channable:generate:token` | Genereer of vernieuw het API token |

---

## channable:selftest

Voert een reeks diagnostische tests uit om te verifiëren dat uw configuratie correct is.

```bash
bin/magento channable:selftest
```

**Output:** Toont elke test met het resultaat (success/error) en een bericht met de status.

**Gebruik dit wanneer:**
- U de extensie voor het eerst configureert
- U verbindingsproblemen troubleshoot
- U configuratie wilt verifiëren na wijzigingen

---

## channable:item:update

Pusht handmatig geïnvalideerde producten naar Channable. Dit is dezelfde actie die via cron draait.

```bash
# Update alle ingeschakelde stores
bin/magento channable:item:update

# Update alleen specifieke store
bin/magento channable:item:update --store-id=1
```

**Opties:**

| Optie | Beschrijving |
|-------|--------------|
| `--store-id` | Verwerk alleen deze store ID. Indien weggelaten worden alle ingeschakelde stores verwerkt. |

**Output:** Toont het aantal bijgewerkte producten per store.

**Gebruik dit wanneer:**
- U directe sync nodig heeft zonder te wachten op cron
- U productupdateproblemen debugt
- Na bulk cataloguswijzigingen

---

## channable:order:simulate

Maakt een testorder aan om uw order import configuratie te verifiëren.

```bash
# Basis testorder (verplicht: store-id)
bin/magento channable:order:simulate --store-id=1

# Test met specifiek product
bin/magento channable:order:simulate --store-id=1 --product-id=42

# Test met hoeveelheid
bin/magento channable:order:simulate --store-id=1 --product-id=42 --qty=3

# Test met ander land
bin/magento channable:order:simulate --store-id=1 --country-code=DE

# Test FBB/LVB order
bin/magento channable:order:simulate --store-id=1 --lvb=1
```

**Opties:**

| Optie | Verplicht | Beschrijving |
|-------|-----------|--------------|
| `--store-id` | Ja | Store view ID voor de order |
| `--product-id` | Nee | Specifieke product ID (willekeurig indien weggelaten) |
| `--qty` | Nee | Order hoeveelheid (standaard: 1) |
| `--country-code` | Nee | Landcode voor adressen (standaard: NL) |
| `--lvb` | Nee | Zet op 1 voor FBB/LVB order simulatie |

**Output:** Toont de aangemaakte order increment ID bij succes, of foutmelding bij mislukking.

**Gebruik dit wanneer:**
- U order import configuratie test
- U verzendmethode toewijzing verifieert
- U test voordat u live gaat met een marketplace

---

## channable:generate:token

Genereert een nieuw API token voor Channable verbindingen. Het token wordt gebruikt in feed en webhook URLs.

```bash
# Genereer token (mislukt als token al bestaat)
bin/magento channable:generate:token

# Forceer regeneratie token
bin/magento channable:generate:token --force=1
```

**Opties:**

| Optie | Beschrijving |
|-------|--------------|
| `--force` | Zet op 1 om token te regenereren ook als er al een bestaat |

**Belangrijk:** Na het regenereren van het token moet u alle verbindingen in Channable bijwerken met de nieuwe feed/webhook URLs. Het oude token werkt direct niet meer. Het commando vervangt het token van de standaardscope; een token dat met `config:set` voor één website of store view is ingesteld houdt zijn eigen waarde en moet apart worden vervangen of verwijderd.

**Hoe het token wordt opgeslagen:** het token wordt versleuteld opgeslagen met de encryptiesleutel van de winkel. De feed- en webhook-URLs in de configuratie tonen het token zelf. Een token uit een eerdere versie wordt bij `setup:upgrade` versleuteld en houdt dezelfde waarde, dus de verbindingen in Channable blijven zoals ze zijn. Herlaad PHP of leeg de opcache na de update, zoals bij elke update: code van de eerdere versie kan het versleutelde token niet lezen en weigert verzoeken van Channable totdat de nieuwe code draait. Na een wijziging van de encryptiesleutel blijft het token werken zolang de oude sleutel in `env.php` staat, net als elke andere versleutelde instelling. Op Magento 2.4.7 en eerder zet een sleutelwijziging via System > Other Settings > Manage Encryption Key het token om naar de nieuwe sleutel. Vanaf Magento 2.4.9 doet `bin/magento encryption:data:re-encrypt core_config_data` dat na `encryption:key:change`.

Meldt het error-log dat het token niet ontsleuteld kan worden, dan is de encryptiesleutel gewijzigd zonder de oude sleutel (bijvoorbeeld een database die naar een andere omgeving is gekopieerd): genereer een nieuw token met `--force=1` en werk de verbindingen in Channable bij. Teruggaan naar een eerdere versie van de module na deze update vraagt ook een nieuw token.

**Gebruik dit wanneer:**
- Initiële setup (token wordt automatisch gegenereerd, zelden nodig)
- Beveiligingsproblemen (token kan zijn blootgesteld)
- Troubleshooting authenticatieproblemen

---

## Voorbeelden

### Volledige deployment workflow

```bash
# Na het deployen van codewijzigingen
bin/magento setup:upgrade
bin/magento cache:flush

# Verifieer configuratie
bin/magento channable:selftest

# Test order import
bin/magento channable:order:simulate --store-id=1

# Push eventuele pending productupdates
bin/magento channable:item:update
```

### Debug productsync problemen

```bash
# Controleer eerst configuratie
bin/magento channable:selftest

# Forceer push updates voor specifieke store
bin/magento channable:item:update --store-id=1
```

### Test internationale orders

```bash
# Test Duitse order
bin/magento channable:order:simulate --store-id=1 --country-code=DE

# Test Belgische order
bin/magento channable:order:simulate --store-id=1 --country-code=BE

# Test US order (inclusief staat)
bin/magento channable:order:simulate --store-id=1 --country-code=US
```

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-channable-connect.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/support) - Hulp van ons team
