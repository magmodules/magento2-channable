# Product Feed Configuratie

Deze handleiding behandelt alle product feed instellingen voor [Channable Connect](https://www.magmodules.nl/magento2-channable-connect.html). U leert hoe u uw productattributen koppelt, verschillende producttypes verwerkt, filtert welke producten worden opgenomen, en geavanceerde opties configureert zoals voorraaddata en levertijden. De feed is wat Channable gebruikt om uw catalogus te synchroniseren, dus dit goed instellen is essentieel voor accurate productvermeldingen.

**Locatie:** Channable → Product Feed

---

## Algemeen

### Inschakelen

Schakelt de productfeed in of uit voor deze storeview. Wanneer ingeschakeld, kan Channable uw productdata ophalen via de gegenereerde feed URL.

### Producten per Pagina

Bepaalt hoeveel producten Channable per verzoek importeert. Dit beperkt niet uw totale aantal producten—het verdeelt de import over meerdere verzoeken om de serverbelasting te verminderen.

**Wanneer aanpassen:**
- Verlaag dit als u timeouts of geheugenproblemen ziet tijdens het genereren van de feed
- De standaard van 250 werkt goed voor de meeste winkels

---

## Productdata

Koppel uw Magento attributen aan de standaard Channable velden. Dit zorgt ervoor dat uw productinformatie correct verschijnt in Channable en op de marketplaces waar u verkoopt.

### Algemene Velden

#### Naam

Het attribuut dat wordt gebruikt voor producttitels. De meeste winkels gebruiken het standaard `name` attribuut, maar u heeft mogelijk een apart attribuut voor marketplace-specifieke titels.

#### Omschrijving

Het attribuut voor productomschrijvingen. U kunt `description`, `short_description`, of een aangepast attribuut gebruiken als u aparte omschrijvingen voor marketplaces bijhoudt.

#### Merk

Koppelt naar het fabrikant- of merkveld. Marketplaces vereisen dit vaak voor productmatching en categorisatie.

**Wanneer te gebruiken:**
- Selecteer uw `manufacturer` of aangepast merk-attribuut
- Belangrijk voor marketplaces zoals bol.com en Amazon die merk gebruiken voor productmatching

#### EAN / GTIN

Het barcode-attribuut (EAN, UPC of GTIN). Dit is cruciaal voor marketplace vermeldingen—de meeste platforms vereisen geldige barcodes om producten te kunnen listen.

**Wanneer te gebruiken:**
- Koppel dit aan uw EAN/GTIN attribuut
- Als u geen barcodes heeft, staan sommige marketplaces uitzonderingen toe, maar de productzichtbaarheid zal beperkt zijn

### Afbeeldingsbron

#### Bron

Kies waar productafbeeldingen vandaan komen:
- **Base Image** - Exporteert alleen de hoofdafbeelding
- **Alle Afbeeldingen** - Exporteert de hoofdafbeelding plus eventuele extra galerij-afbeeldingen

**Aanbevolen:** Alle Afbeeldingen, zodat marketplaces meerdere productfoto's kunnen tonen.

#### Hoofdafbeelding

Bij gebruik van "Alle Afbeeldingen" bepaalt dit welke afbeelding de primaire afbeelding wordt. Andere afbeeldingen worden geëxporteerd als extra afbeeldingen.

#### Verborgen Afbeeldingen Opnemen

Of afbeeldingen die als verborgen zijn gemarkeerd in de Magento galerij moeten worden opgenomen. Schakel dit in als u afbeeldingen heeft die specifiek voor marketplaces zijn en die u niet op uw webshop wilt tonen.

### Overige Velden

#### SKU

Het attribuut voor product-SKU. Meestal het standaard `sku` attribuut, maar sommige winkels gebruiken aangepaste identificatienummers voor marketplace vermeldingen.

#### Maat

Koppelt uw maat-attribuut voor producten waar maat relevant is (kleding, schoenen, etc.).

#### Kleur

Koppelt uw kleur-attribuut. Belangrijk voor modeproducten en helpt marketplaces productvarianten te groeperen.

#### Materiaal

Koppelt uw materiaal-attribuut (katoen, leer, plastic, etc.).

#### Geslacht

Koppelt uw geslacht-attribuut voor producten die geslachtsspecifiek zijn.

---

## Producttypes

Configureer hoe verschillende Magento producttypes naar Channable worden geëxporteerd.

### Configureerbare Producten

Configureerbare producten in Magento bestaan uit een hoofdproduct met meerdere simple product varianten (zoals verschillende maten of kleuren).

#### Gebruik Configureerbare/Simple Producten

Kies wat te exporteren:
- **Alleen Gekoppelde Simple Producten** - Exporteer alleen de simple varianten, niet het configureerbare hoofdproduct
- **Alleen Configureerbaar Product** - Exporteer alleen het hoofdproduct
- **Beide** - Exporteer zowel hoofd- als simple producten

**Aanbevolen:** Alleen Gekoppelde Simple Producten. Marketplaces willen de daadwerkelijk koopbare items (de simples), niet het abstracte configureerbare hoofdproduct.

#### Gebruik Parent URL voor Simples

Hoe om te gaan met URLs voor simple producten:
- **Nee** - Gebruik de eigen URL van het simple product
- **Ja** - Gebruik de URL van het configureerbare hoofdproduct
- **Ja, met Auto-Link** - Gebruik de parent URL met parameters die de variant vooraf selecteren

**Aanbevolen:** Ja, met Auto-Link. Klanten komen op de configureerbare productpagina met de juiste variant al geselecteerd.

#### Gebruik Parent Afbeelding voor Simples

Wanneer afbeeldingen van het configureerbare hoofdproduct te gebruiken:
- **Nee** - Gebruik altijd de afbeeldingen van het simple product
- **Ja** - Gebruik altijd de afbeeldingen van het hoofdproduct
- **Alleen indien Leeg** - Gebruik parent afbeeldingen alleen wanneer het simple er geen heeft

**Aanbevolen:** Alleen indien Leeg. Zo gebruiken simples met eigen afbeeldingen die, maar simples zonder afbeeldingen vallen terug op het hoofdproduct.

#### Gebruik Parent Data voor Simples

Selecteer welke attributen van het hoofdproduct moeten komen in plaats van het simple. Handig voor attributen zoals omschrijving die typisch alleen op het hoofdproduct worden ingevuld.

**Wanneer te gebruiken:**
- Selecteer `description` als uw simples geen eigen omschrijvingen hebben
- Selecteer geen variant-specifieke attributen zoals kleur of EAN—die moeten van het simple komen

#### Gebruik Fallback alleen op Niet-Zichtbare Simples

Wanneer ingeschakeld, is de parent data fallback alleen van toepassing op simples met zichtbaarheid "Niet Individueel Zichtbaar." Simples die zichtbaar zijn in de catalogus worden behandeld als zelfstandige producten.

**Aanbevolen:** Ja. Dit voorkomt dat per ongeluk data wordt overschreven op simples die bedoeld zijn om zelfstandig verkocht te worden.

### Bundel Producten

Bundel producten combineren meerdere items in één koopbaar product.

#### Gebruik Bundel Producten

- **Alleen Bundel Product** - Exporteer alleen de bundel, niet de componentproducten
- **Alleen Gekoppelde Simple Producten** - Exporteer alleen de componentproducten
- **Beide** - Exporteer bundel en componenten

**Aanbevolen:** Alleen Bundel Product. De bundel is wat klanten daadwerkelijk aanschaffen.

De overige bundelopties (Parent URL, Parent Afbeelding, Parent Data, Niet-Zichtbare Fallback) werken hetzelfde als bij configureerbare producten.

#### Schakel Bundel Voorraadberekening In

Berekent de voorraad van de bundel op basis van de laagste beschikbare voorraad van de componenten, aangepast aan hoeveel van elke component de bundel vereist.

**Aanbevolen:** Ja. Dit zorgt ervoor dat uw bundel niet te veel verkoopt wanneer een component opraakt.

### Gegroepeerde Producten

Gegroepeerde producten tonen meerdere gerelateerde producten samen op één pagina.

#### Gebruik Gegroepeerde Producten

- **Alleen Gegroepeerd Product** - Exporteer het gegroepeerde product zelf
- **Alleen Gekoppelde Simple Producten** - Exporteer alleen de individuele producten
- **Beide** - Exporteer beide

**Aanbevolen:** Alleen Gegroepeerd Product, aangezien dat de pagina is die klanten zullen bezoeken.

#### Parent Prijs

Hoe de prijs van het gegroepeerde product te bepalen:
- **Min Prijs** - Gebruik het laagst geprijsde item in de groep
- **Max Prijs** - Gebruik het hoogst geprijsde item
- **Som** - Tel alle items bij elkaar op

---

## Filteropties

Bepaal welke producten in uw Channable feed verschijnen.

### Filter op Status

#### Uitgeschakelde Producten Toevoegen

Standaard worden alleen ingeschakelde producten geëxporteerd. Zet dit aan als u uitgeschakelde producten in uw feed nodig heeft (zeldzaam).

### Filter op Zichtbaarheid

#### Inschakelen

Schakel zichtbaarheidsfiltering in om te bepalen welke producten verschijnen op basis van hun Magento zichtbaarheidsinstelling.

#### Voeg Alleen Producten Toe met de Volgende Zichtbaarheid

Selecteer welke zichtbaarheidsniveaus op te nemen:
- Niet Individueel Zichtbaar
- Catalogus
- Zoeken
- Catalogus, Zoeken

**Typische setup:** Neem "Catalogus, Zoeken" en "Catalogus" op voor producten die u op marketplaces wilt.

### Filter op Categorie

#### Inschakelen

Schakel categorie-gebaseerde filtering in.

#### Type Filter

- **Includeren** - Exporteer alleen producten in de geselecteerde categorieën
- **Excluderen** - Exporteer alle producten behalve die in de geselecteerde categorieën

#### Categorie

Selecteer welke categorieën in te sluiten of uit te sluiten.

**Belangrijk voor Includeren:** Simple producten binnen configureerbare producten moeten ook zijn toegewezen aan de geselecteerde categorieën. Controleer het tabblad "Producten in categorie" in uw categorie-instellingen om dit te verifiëren.

**Belangrijk voor Excluderen:** Producten in meerdere categorieën moeten uit alle categorieën worden uitgesloten om gefilterd te worden.

### Niet Op Voorraad Uitsluiten

#### Inschakelen

Wanneer ingeschakeld worden producten die niet op voorraad zijn uitgesloten van de feed. Handig als u geen producten wilt listen die klanten niet kunnen kopen.

### Geavanceerde Filters

#### Ingeschakeld

Schakel geavanceerde attribuut-gebaseerde filtering in. Hiermee kunt u aangepaste regels maken om precies te bepalen welke producten in uw feed verschijnen.

#### Filtercondities

Maak aangepaste filterregels op basis van elk productattribuut. Elke conditie bestaat uit drie delen:

1. **Attribuut** - Het productattribuut om te controleren (bijv. prijs, merk, kleur)
2. **Conditie** - Het vergelijkingstype (is gelijk aan, is niet gelijk aan, groter dan, kleiner dan, bevat, etc.)
3. **Waarde** - De waarde om mee te vergelijken

**Hoe filtering werkt:**
- Producten die aan alle condities **voldoen** worden **opgenomen** in de feed
- Producten die **niet voldoen** worden **uitgesloten** van de feed
- Meerdere condities werken met EN-logica (alle moeten matchen)

**Voorbeelden:**

| Attribuut | Conditie | Waarde | Resultaat |
|-----------|----------|--------|-----------|
| prijs | groter dan | 10 | Alleen producten met prijs boven €10 worden opgenomen |
| merk | is niet gelijk aan | Test Merk | Producten van "Test Merk" worden uitgesloten |
| qty | groter dan | 0 | Alleen producten met voorraad worden opgenomen |
| special_price | is niet leeg | - | Alleen producten met een speciale prijs worden opgenomen |

**Tip:** Om specifieke producten uit te sluiten, gebruik "is niet gelijk aan" of "bevat niet" condities. Om alleen specifieke producten op te nemen, gebruik "is gelijk aan" of "bevat" condities.

**Best practice voor complexe filtering:** Als u zeer complexe filterlogica nodig heeft, overweeg dan om een simpel Ja/Nee attribuut aan te maken zoals `include_in_channable_feed` op uw producten. Filter vervolgens op dat ene attribuut. Deze aanpak is makkelijker te beheren, betrouwbaarder, en geeft u volledige controle op productniveau—vooral handig wanneer filterregels lastig te onderhouden worden.

---

## Geavanceerde Opties

### Extra Velden

Voeg aangepaste attribuutkoppelingen toe naast de standaard velden. Klik op "Toevoegen" om elk Magento attribuut te koppelen aan een aangepaste veldnaam in Channable.

**Wanneer te gebruiken:**
- U heeft marketplace-specifieke attributen nodig (zoals Amazon bullet points)
- U heeft aangepaste attributen die Channable nodig heeft voor feed regels

### Voorraaddata

#### Ingeschakeld

Schakel voorraadveld-export in om voorraadinformatie in uw feed op te nemen.

#### Velden

Selecteer welke voorraadvelden op te nemen:
- Voorraadstatus
- Hoeveelheid
- Voorraad beheren
- En meer

#### Forceer NON-MSI

Forceert het gebruik van legacy voorraadaantallen, MSI reserveringen en verkoopbare hoeveelheid worden genegeerd. Schakel dit alleen in als u MSI niet gebruikt en uw feed-hoeveelheden incorrect zijn.

**Aanbevolen:** Nee, tenzij u specifieke voorraadsynchronisatieproblemen heeft.

#### Voorraadbronnen Opnemen

Bij gebruik van MSI worden voorraadgegevens per voorraadbron in uw feed opgenomen, in het veld `inventory_source_items`. Alleen de bronnen die aan de stock van de website van de winkel zijn gekoppeld worden opgenomen. Een bronartikel dat op Niet op voorraad staat, of dat bij een uitgeschakelde bron hoort, wordt met hoeveelheid 0 geëxporteerd.

Met **Schakel Bundel Voorraadberekening In** aan krijgen bundels dit veld ook. De bronnen worden doorlopen in de prioriteitsvolgorde van de stock, en elke bron krijgt de bundels die pas compleet te maken zijn zodra die bron meedoet. Een bundel die één stuk uit een bron met lagere prioriteit nodig heeft, telt onder die bron. Zo kunt u er een langere levertijd op baseren, op dezelfde manier als bij simpele producten.

Voorbeeld: een bundel van 1× A en 2× B, met A = 10 en B = 5 in de eerste bron en A = 5 en B = 30 in de tweede. De eerste bron alleen maakt 2 bundels compleet (B beperkt het tot 5 / 2), beide bronnen samen 15. De feed toont 2 voor de eerste bron en 13 voor de tweede.

Elk component telt mee met de hoeveelheid die het op een bron heeft, ook als de voorraad niet wordt beheerd of backorders zijn toegestaan, net als bij de hoeveelheid van de bundel. Een negatieve hoeveelheid op één bron wordt verrekend met de andere bronnen van dat component, de laagste prioriteit eerst. Een component dat op niet op voorraad staat maakt de bundel niet leverbaar, ook als het nog een hoeveelheid heeft. De hoeveelheden per bron houden geen rekening met reserveringen, bij simpele producten en bundels niet.

### Levertijd

Configureer levertijden op basis van voorraadstatus. U kunt verschillende levertijdberichten instellen voor producten die op voorraad zijn en producten die niet op voorraad zijn.

### BTW

#### BTW Berekening

Hoe prijzen moeten worden geëxporteerd:
- **Exclusief BTW** - Exporteer prijzen zonder BTW
- **Inclusief BTW** - Exporteer prijzen met BTW inbegrepen
- **Gebruik Magento BTW Instellingen** - Volg uw Magento BTW configuratie

#### Voeg Zowel Excl. als Incl. Prijzen Toe

Wanneer ingeschakeld worden beide prijsvarianten geëxporteerd. Handig wanneer verschillende marketplaces verschillende prijsformaten vereisen.

### Content Staging

#### Gebruik Row ID voor Simple/Parent Relaties

Een experimentele optie voor Magento Commerce met Content Staging. Schakel alleen in als uw configureerbare/simple productrelaties niet kloppen in de feed.

---

## Feed URLs

Onderaan de Product Feed configuratie vindt u de gegenereerde feed URLs voor elke storeview. Kopieer deze URLs naar uw Channable account om uw productcatalogus te verbinden.

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-channable-connect.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/support) - Hulp van ons team
