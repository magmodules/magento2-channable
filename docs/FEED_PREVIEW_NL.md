# Feed Preview & Product Debug

Voordat u uw feed met Channable verbindt, wilt u verifiëren dat uw productdata correct wordt geëxporteerd. [Channable Connect](https://www.magmodules.nl/magento2-channable-connect.html) bevat een preview-functie waarmee u uw feed-configuratie kunt inspecteren, kunt zien welke attributen zijn gekoppeld, en de daadwerkelijke productoutput kunt bekijken. U kunt ook individuele producten debuggen om precies te zien welke data naar Channable wordt gestuurd.

---

## Waar Feed Preview te Vinden

Navigeer naar **Channable → Product Feed** in uw Magento admin panel en scroll naar beneden naar de **Channable - Feeds** sectie. U ziet een lijst van alle storeviews met hun feed-opties:

| Link | Beschrijving |
|------|--------------|
| **Preview** | Opent een leesbare preview van uw feed met configuratiedetails en productoutput |
| **JSON Product Feed** | Opent de ruwe JSON feed URL (dit is wat Channable ophaalt) |
| **Auto Connect with Channable** | Opent Channable met vooraf ingevulde verbindingsdetails voor snelle setup |

Elke storeview heeft een eigen rij met unieke URLs.

---

## De Preview Gebruiken

Klik op de **Preview** link voor een storeview om de feed preview pagina te openen. De preview toont drie hoofdsecties:

### Config Values

Een tabel met uw huidige feed-configuratie:
- **Config** - Algemene instellingen zoals extensieversie, productaantallen, paginatie-info
- **Attributes** - Alle gekoppelde attributen met de veldnaam, bronattribuut en fallback-gedrag (Simple/Configurable/Bundle/Grouped)

### Filters

Als u geavanceerde filters heeft geconfigureerd, worden deze hier getoond:
- Filter attribuut
- Conditie (gelijk aan, niet gelijk aan, groter dan, etc.)
- Filterwaarde

### Feed Output

De daadwerkelijke productdata die naar Channable wordt gestuurd, weergegeven in een leesbaar formaat. Dit toont alle velden en hun waarden voor elk product.

---

## Een Specifiek Product Debuggen

Om de feed-data voor een specifiek product te bekijken, voeg `/pid/{product_id}` toe aan de preview URL:

**Basis preview URL:**
```
https://uwwinkel.nl/channable/feed/preview/id/{store_id}/token/{token}/no-cache/{timestamp}
```

**Debug specifiek product:**
```
https://uwwinkel.nl/channable/feed/preview/id/{store_id}/token/{token}/no-cache/{timestamp}/pid/42
```

Vervang `42` met uw daadwerkelijke product ID (entity_id, niet SKU).

### Hoe het Product ID Toe te Voegen

1. Klik op de **Preview** link in de Feeds sectie
2. Bekijk de URL in uw browser
3. Voeg `/pid/{product_id}` toe aan het einde van de URL
4. Druk op Enter om te herladen met alleen dat product

**Voorbeeld:**
```
# Originele preview URL
https://mijnwinkel.nl/channable/feed/preview/id/1/token/abc123/no-cache/1702100000

# Debug product ID 42
https://mijnwinkel.nl/channable/feed/preview/id/1/token/abc123/no-cache/1702100000/pid/42
```

### Wat U Ziet

Bij het debuggen van een specifiek product toont de preview:
- Alle configuratiewaarden (zelfde als reguliere preview)
- Complete feed-output voor alleen dat ene product
- Alle gekoppelde attributen en hun waarden
- Parent/child relaties voor configureerbare producten
- Berekende prijzen (met/zonder BTW)
- Afbeelding URLs
- Categoriedata
- Voorraadinformatie
- Eventuele extra velden die u heeft geconfigureerd

---

## URL Parameters

De preview URL ondersteunt verschillende parameters:

| Parameter | Beschrijving | Voorbeeld |
|-----------|--------------|-----------|
| `id` | Storeview ID (verplicht) | `id/1` |
| `token` | Beveiligingstoken (verplicht) | `token/abc123` |
| `page` | Paginanummer voor gepagineerde feeds | `page/2` |
| `pid` | Debug een specifiek product op ID | `pid/42` |
| `currency` | Override valuta voor prijzen | `currency/USD` |
| `no-cache` | Cache buster timestamp | `no-cache/1702100000` |

**Voorbeeld met meerdere parameters:**
```
https://uwwinkel.nl/channable/feed/preview/id/1/token/abc123/page/2/pid/42/currency/EUR
```

---

## Veelvoorkomende Toepassingen

### Attribuutkoppeling Verifiëren

1. Open de Preview voor uw store
2. Controleer de **Attributes** tabel aan de rechterkant
3. Verifieer dat elk veld het correcte bronattribuut toont
4. Controleer de Fallback kolom voor configureerbare/bundel producten

### Ontbrekend Product Debuggen

Als een product niet in uw feed verschijnt:

1. Haal het entity ID van het product op uit de Magento admin
2. Open Preview en voeg `/pid/{id}` toe aan de URL
3. Als het product verschijnt: Controleer uw filterinstellingen
4. Als "No products found": Het product wordt mogelijk gefilterd door zichtbaarheid, voorraad of categoriefilters

### Prijsberekening Controleren

1. Open Preview met een specifiek product ID
2. Zoek naar `price`, `sale_price`, `price_ex`, `sale_price_ex` in de output
3. Verifieer dat BTW correct wordt berekend op basis van uw instellingen

### Afbeelding URLs Verifiëren

1. Debug een specifiek product
2. Vind de `image` en `additional_imagelink` velden
3. Open de URLs om te verifiëren dat afbeeldingen toegankelijk zijn
4. Controleer dat de juiste hoofdafbeelding is geselecteerd

### Configureerbaar Product Output Testen

1. Vind een simple product dat bij een configureerbaar product hoort
2. Debug dat simple product op ID
3. Controleer dat parent URL, parent afbeelding en parent data fallbacks werken
4. Verifieer dat variant-specifieke data (kleur, maat, EAN) van het simple komt

---

## Probleemoplossing

### "Params missing!"

De URL mist verplichte parameters (store ID of token).

**Oplossing:** Gebruik de Preview link vanuit het admin panel—deze bevat alle verplichte parameters.

### "Please enable extension and flush cache!"

De feed is niet ingeschakeld voor deze storeview.

**Oplossing:** Ga naar **Channable → Product Feed → General → Enable** en zet op Ja, leeg daarna de cache.

### "Token invalid!"

Het token in de URL komt niet overeen met het geconfigureerde token.

**Oplossing:** Gebruik de Preview link vanuit het admin panel om een URL met het correcte token te krijgen.

### "No products found in current selection / page"

Geen producten matchen uw huidige filterinstellingen, of u bent voorbij de laatste pagina genavigeerd.

**Oplossing:**
- Controleer uw filterinstellingen (zichtbaarheid, voorraad, categorie, geavanceerde filters)
- Probeer pagina 1: verwijder of wijzig de `page` parameter
- Bij het debuggen van een specifiek product, verifieer dat het product ID bestaat en is ingeschakeld

### Preview toont waarschuwing over pricing attributen

De preview heeft `price` of `special_price` gedetecteerd in uw extra velden.

**Waarom dit belangrijk is:** Deze attributen worden al automatisch door de feed afgehandeld. Ze toevoegen als extra velden kan dubbele of incorrecte prijsdata veroorzaken.

**Oplossing:** Verwijder `price` en `special_price` uit uw Extra Velden configuratie.

---

## JSON Feed vs Preview

| Functie | Preview | JSON Feed |
|---------|---------|-----------|
| Formaat | Leesbare HTML | Ruwe JSON |
| Toont config | Ja | Nee (alleen producten) |
| Toont attributen | Ja | Nee |
| Gebruik voor | Debugging | Channable verbinding |
| Gecached | Nee (heeft cache buster) | Ja (voor prestaties) |

Gebruik **Preview** voor debugging en verificatie. Gebruik **JSON Product Feed** alleen om de ruwe output te zien of de daadwerkelijke feed URL te testen.

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-channable-connect.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/contact.html) - Hulp van ons team
