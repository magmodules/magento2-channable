# Quick Start Guide

Krijg [Channable Connect](https://www.magmodules.nl/magento2-channable-connect.html) in enkele minuten werkend. Deze handleiding leidt u door de essentiële setup-stappen om uw Magento winkel te verbinden met Channable en te beginnen met verkopen op marketplaces.

---

## Stap 1: Installeer de Extensie

### Via Composer (aanbevolen)

```bash
composer require magmodules/magento2-channable
bin/magento module:enable Magmodules_Channable
bin/magento setup:upgrade
bin/magento cache:flush
```

### Verifieer Installatie

```bash
bin/magento channable:selftest
```

Alle tests zouden "success" moeten tonen. Zo niet, controleer de foutmeldingen en bekijk de Probleemoplossing documentatie.

---

## Stap 2: Schakel de Module In

1. Ga naar **Channable → General** in uw Magento admin
2. Zet **Enable** op Yes
3. Klik op **Save Config**
4. Leeg cache: **System → Cache Management → Flush Magento Cache**

---

## Stap 3: Configureer Uw Product Feed

1. Ga naar **Channable → Product Feed**
2. Configureer de essentiële instellingen:

| Instelling | Aanbevolen Waarde |
|------------|-------------------|
| Enable | Yes |
| Name | Uw `name` attribuut |
| Description | Uw `description` attribuut |
| Brand | Uw `manufacturer` of merk attribuut |
| EAN/GTIN | Uw barcode attribuut |
| Image Source | All Images |

3. Onder **Product Types → Configurable Products**:
   - Use Configurable/Simple Products: **Only Linked Simple Products**
   - Use Parent URL for Simples: **Yes, with Auto-Link**
   - Use Parent Image for Simples: **Only if Empty**

4. Klik op **Save Config**

### Verkrijg Uw Feed URL

Scroll naar beneden naar de **Feeds** sectie. U ziet uw storeviews met:
- **Preview** - Test uw feed configuratie
- **JSON Product Feed** - De URL die Channable nodig heeft
- **Auto Connect** - Snelle verbinding met Channable

Klik op **Preview** om te verifiëren dat uw producten correct verschijnen.

---

## Stap 4: Verbind Feed met Channable

1. Log in op uw [Channable account](https://app.channable.com)
2. Maak een nieuw project of open een bestaand project
3. Voeg een nieuwe importbron toe en selecteer **Magento 2**
4. Kies een van de opties:
   - Klik op **Auto Connect with Channable** in Magento, of
   - Kopieer de **JSON Product Feed** URL en plak deze in Channable

Channable zal nu uw productcatalogus ophalen.

---

## Stap 5: Schakel Order Import In (Optioneel)

Als u verkoopt op marketplaces (bol.com, Amazon, etc.), schakel order import in:

1. Ga naar **Channable → Orders**
2. Zet **Enable** op Yes
3. Configureer order instellingen:

| Instelling | Aanbevolen Waarde |
|------------|-------------------|
| Default Shipping Method | Uw marketplace verzendmethode |
| Fallback Shipping Method | Een backup methode |
| Create Invoice | Yes |
| Order ID Prefix | "CH-" of "M-" |

4. Klik op **Save Config**

### Verkrijg Uw Webhook URL

Scroll naar de **Webhooks** sectie en kopieer de webhook URL voor uw storeview.

### Configureer in Channable

1. Ga in Channable naar uw marketplace verbindingsinstellingen
2. Plak de webhook URL in het order webhook veld
3. Sla de instellingen op

### Test de Verbinding

Klik op **Import Test Order** in de Webhooks tabel om te verifiëren dat alles werkt.

---

## Stap 6: Schakel Product Updates In (Optioneel)

Houd uw marketplace voorraad en prijzen gesynchroniseerd in real-time:

1. Ga naar **Channable → Product Updates**
2. Zet **Enable** op Yes
3. Configureer de webhook per storeview
4. Onder **Settings**:
   - Cron Enable: Yes
   - Frequency: Elke 5-15 minuten

5. Klik op **Save Config**
6. Kopieer de webhook URL naar uw Channable account

---

## Verificatie Checklist

Loop door deze checklist om te bevestigen dat alles werkt:

- `bin/magento channable:selftest` toont allemaal success
- Feed Preview toont uw producten correct
- Channable importeert uw feed succesvol
- Testorder importeert succesvol (indien orders ingeschakeld)
- Product updates worden verstuurd (controleer Product Updates grid)

---

## Veelvoorkomende Setup Problemen

### Producten verschijnen niet in feed
- Controleer productzichtbaarheid (moet "Catalogus" of "Catalogus, Zoeken" zijn)
- Verifieer dat producten zijn ingeschakeld en op voorraad
- Bekijk filterinstellingen in Product Feed configuratie

### Orders worden niet geïmporteerd
- Verifieer dat webhook URL correct is in Channable
- Controleer of verzendmethode bestaat en is ingeschakeld
- Voer een testorder uit om specifieke foutmeldingen te zien

### Feed URL geeft fout
- Zorg dat module is ingeschakeld
- Leeg Magento cache
- Voer `bin/magento channable:selftest` uit

Voor meer hulp, zie de Probleemoplossing documentatie.

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-channable-connect.html)

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/contact.html)
