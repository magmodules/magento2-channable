# Product Updates Grid

Het Product Updates Grid toont alle producten in de wachtrij voor real-time updates naar Channable. Gebruik het om te monitoren welke producten gesynchroniseerd moeten worden, handmatig updates te triggeren en sync-problemen te troubleshooten.

**Locatie:** Channable → Item Updates

---

## Kolommen

| Kolom | Beschrijving |
|-------|--------------|
| **Item ID** | Interne item ID |
| **Store** | Magento storeview |
| **Product** | Productnaam |
| **GTIN** | Product barcode/EAN |
| **Price** | Huidige productprijs |
| **Discount Price** | Speciale/actieprijs (indien van toepassing) |
| **Qty** | Huidige voorraadhoeveelheid |
| **In Stock** | Voorraadbeschikbaarheid |
| **Updated At** | Wanneer de productdata laatst is gewijzigd |
| **Last Call** | Wanneer de update laatst naar Channable is verstuurd |
| **Status** | Sync status bericht |
| **Result** | Resultaat van de laatste sync poging |
| **Needs Update** | Of het product in de wachtrij staat voor update |

---

## Toolbar Knoppen

| Knop | Beschrijving |
|------|--------------|
| **Run Manual** | Verwerk direct alle wachtende updates |
| **Flush All Items** | Leeg de volledige update wachtrij |

---

## Massa Acties

Selecteer meerdere items en gebruik:

| Actie | Beschrijving |
|-------|--------------|
| **Add to Update Que** | Markeer geselecteerde producten voor update |

---

## Hoe Producten in Dit Grid Komen

Producten worden automatisch aan dit grid toegevoegd wanneer uw productfeed wordt opgehaald. Wanneer Product Updates is ingeschakeld, wordt elk product in uw feed hier geregistreerd voor real-time tracking.

**Vereisten:**
1. **Product Updates ingeschakeld** - Ga naar **Channable → Product Updates** en zet **Enable** op Yes voor de storeview
2. **Feed moet opgehaald worden** - De feed moet minstens één keer worden opgevraagd nadat Product Updates is ingeschakeld

**Hoe het grid handmatig te vullen:**
1. Schakel Product Updates in voor uw storeview
2. Ga naar **Channable → Product Feed**
3. Scroll naar beneden naar de **Feeds** sectie
4. Klik op de **JSON Product Feed** link voor uw storeview
5. Wacht tot de feed volledig is geladen (dit voegt alle producten toe aan het grid)

**Belangrijk:** Als het grid leeg is, zorg dat Product Updates is ingeschakeld en open vervolgens de JSON Product Feed link om het te vullen. Channable doet dit automatisch wanneer het uw feed ophaalt.

---

## Hoe Producten Worden Geïnvalideerd

Producten worden automatisch gemarkeerd voor update (**Needs Update = Yes**) wanneer wijzigingen worden gedetecteerd:

| Trigger | Beschrijving |
|---------|--------------|
| **Product Opslaan** | Elke productattribuut wijziging in admin |
| **Voorraad Wijziging** | Voorraad hoeveelheid of status updates |
| **Order Geplaatst** | Producten in orders worden gemarkeerd voor voorraad sync |
| **Order Geannuleerd** | Geannuleerde orderitems worden opnieuw gemarkeerd |
| **Cron Check** | Controleert periodiek op recent bewerkte producten |

---

## Hoe Het Werkt

1. Product verandert in Magento (prijs, voorraad, attributen)
2. Product wordt gemarkeerd: **Needs Update = Yes**
3. Cron job draait en stuurt updates naar Channable
4. Na succesvolle sync: **Needs Update = No**, **Last Call** bijgewerkt

---

## Status & Result

De **Status** en **Result** kolommen tonen sync feedback:

- **Queued** - Wacht om verstuurd te worden
- **Success** - Update succesvol verstuurd
- **Error** - Controleer Result kolom voor details

---

## Tips

- **Needs Update = Yes** betekent dat het product in de wachtrij staat
- Gebruik **Run Manual** om direct te synchroniseren zonder op cron te wachten
- **Flush All Items** is handig na grote cataloguswijzigingen om de wachtrij te resetten
- Filter op **Needs Update = Yes** om te zien wat in behandeling is
- Controleer **Last Call** om te verifiëren dat updates regelmatig worden verstuurd

---

## Probleemoplossing

**Producten vast met "Needs Update = Yes":**
- Verifieer dat cron draait: `bin/magento cron:run --group=channable`
- Controleer of Product Updates cron is ingeschakeld in de configuratie
- Bekijk logs op `var/log/channable/`

**Updates bereiken Channable niet:**
- Verifieer dat webhook URL is geconfigureerd in Channable
- Schakel logging in om API calls te debuggen
- Controleer **Result** kolom voor foutmeldingen

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-channable-connect.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/contact.html) - Hulp van ons team
