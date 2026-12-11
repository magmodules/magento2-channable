# Orders Grid

Het Orders Grid toont alle marketplace orders ontvangen via Channable. Gebruik het om order imports te monitoren, mislukte orders te troubleshooten en de status van uw marketplace verkopen te volgen.

**Locatie:** Channable → Channable Orders

---

## Kolommen

| Kolom | Beschrijving |
|-------|--------------|
| **Channable ID** | Unieke identifier van Channable |
| **Store** | Magento storeview waarnaar de order is geïmporteerd |
| **Channel** | Marketplace naam (bol.com, Amazon, etc.) |
| **Channel ID** | Order ID van de marketplace |
| **Products** | Productnamen en hoeveelheden in de order |
| **Customer** | Klantnaam en contactgegevens |
| **Billing Address** | Factuuradres details |
| **Shipping Address** | Verzendadres details |
| **Price** | Ordertotaal en prijsopbouw |
| **Created Order** | Link naar de Magento order (indien succesvol aangemaakt) |
| **Error Message** | Foutdetails voor mislukte imports |
| **Is Test** | Of dit een testorder is |
| **Created At** | Wanneer de order is ontvangen |
| **Updated At** | Laatste update timestamp |
| **Import Status** | Huidige status (New, Imported, Error) |

Sommige kolommen zijn standaard verborgen. Klik op **Columns** om kolommen te tonen/verbergen.

---

## Import Status

| Status | Betekenis |
|--------|-----------|
| **New** | Order ontvangen, wacht op verwerking |
| **Imported** | Succesvol aangemaakt als Magento order |
| **Error** | Import mislukt - controleer Error Message kolom |

---

## Acties

Klik op de **Select** dropdown in de Actions kolom:

- **View Order** - Open de Magento order (indien geïmporteerd)
- **Re-import** - Probeer opnieuw een mislukte order te importeren

---

## Filteren

Gebruik de filters bovenaan om specifieke orders te vinden:

- Filter op **Store View** om orders per store te zien
- Filter op **Import Status** om mislukte orders te vinden
- Filter op **Channel** om orders van een specifieke marketplace te zien
- Filter op **Date Range** om tijdsperiodes te beperken
- Gebruik **Search** voor snel zoeken in alle kolommen

---

## Tips

- Controleer de **Error Message** kolom voor mislukte orders om te begrijpen wat er mis ging
- **Is Test = Yes** geeft orders aan van de testorder simulator
- Klik op het ordernummer in **Created Order** om direct naar de Magento order te gaan

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-channable-connect.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/contact.html) - Hulp van ons team
