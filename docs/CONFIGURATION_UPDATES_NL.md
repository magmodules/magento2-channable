# Product Updates Configuratie

Deze handleiding legt uit hoe u real-time productupdates instelt voor [Channable Connect](https://www.magmodules.nl/magento2-channable-connect.html). Wanneer voorraadniveaus of prijzen veranderen in Magento, kunnen deze updates automatisch naar Channable worden gestuurd—zo blijven uw marketplace vermeldingen accuraat zonder te wachten op de volgende volledige feed-synchronisatie. Dit is vooral handig voor winkels met een hoog volume waar de voorraad vaak verandert.

**Locatie:** Channable → Product Updates

---

## Algemeen

### Inschakelen

Schakelt de productupdates functie in of uit voor deze storeview. Wanneer ingeschakeld, kan Channable real-time voorraad- en prijsupdates ontvangen.

### Producten per Run

Stelt een limiet in op hoeveel producten er per synchronisatiecyclus worden bijgewerkt. Het maximum is 200.

**Aanbevolen:** 50. Dit balanceert updatesnelheid met serverprestaties.

### Webhook

De webhook URL die Channable gebruikt om productupdates op te halen. Dit veld verschijnt op storeview-niveau wanneer u productupdates heeft ingeschakeld. Kopieer deze URL naar uw Channable account om de verbinding tot stand te brengen.

### Ingeschakelde Stores

Toont een overzicht van welke storeviews productupdates ingeschakeld hebben en hun webhook URLs. Dit helpt u om uw multi-store configuratie in één oogopslag te verifiëren.

---

## Instellingen

### Invalidatietype

#### Modus

Kies hoe productwijzigingen worden gedetecteerd:

- **Observer** - Detecteert wijzigingen in real-time wanneer producten worden opgeslagen. Voorraadwijzigingen, prijsupdates en attribuutaanpassingen triggeren directe invalidatie.

- **Cron** - Scant periodiek op gewijzigde producten. Minder direct maar kan betrouwbaarder zijn in sommige serveromgevingen.

**Wanneer Observer te gebruiken:**
- U heeft bijna-directe updates naar marketplaces nodig
- Uw server verwerkt event observers zonder prestatieproblemen

**Wanneer Cron te gebruiken:**
- Observer-gebaseerde updates triggeren niet betrouwbaar
- U geeft de voorkeur aan voorspelbare, geplande updates boven real-time

### Cron

#### Inschakelen

Schakelt het cron-gebaseerde synchronisatieproces in. Wanneer ingeschakeld, zal Magento periodiek wachtende productupdates naar Channable sturen.

**Belangrijk:** Indien uitgeschakeld worden er geen productupdates naar Channable verstuurd, zelfs als producten geïnvalideerd zijn.

#### Frequentie

Hoe vaak de cron job draait om wachtende updates te verwerken:

- **Elke 5 minuten**
- **Elke 15 minuten**
- **Elke 30 minuten**
- **Elk uur**
- **Aangepast**

**Aanbevolen:** Elke 5-15 minuten voor de meeste winkels. Frequentere updates houden vermeldingen accuraat maar verhogen de serverbelasting.

#### Aangepaste Frequentie

Wanneer "Aangepast" is geselecteerd, voer een cron-expressie in voor een aangepast schema. Formaat: `* * * * *` (minuut, uur, dag van maand, maand, dag van week).

Voorbeeld: `*/10 * * * *` draait elke 10 minuten.

---

## Debugging

### Log Calls

Wanneer ingeschakeld worden alle API-calls en productupdates weggeschreven naar het Channable logbestand op `var/log/channable.log`.

**Wanneer inschakelen:**
- Bij het troubleshooten waarom updates Channable niet bereiken
- Om te verifiëren welke producten worden bijgewerkt
- Bij het debuggen van webhook-verbindingsproblemen

**Wanneer uitschakelen:**
- In productieomgevingen waar logging-overhead een probleem is
- Zodra u bevestigd heeft dat updates correct werken

---

## Hoe Product Updates Werken

1. **Productwijzigingen worden gedetecteerd** - Via observers (direct) of cron-scanning (periodiek)

2. **Producten worden in de wachtrij geplaatst** - Gewijzigde producten worden gemarkeerd als "geïnvalideerd" in de wachtrij

3. **Cron verwerkt de wachtrij** - De cron job pakt geïnvalideerde producten op (tot het "Producten per run" limiet)

4. **Updates worden naar Channable gestuurd** - De webhook pusht voorraad- en prijsdata naar Channable

5. **Channable updatet marketplaces** - Channable verwerkt de update en synchroniseert met verbonden marketplaces

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-channable-connect.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/contact.html) - Hulp van ons team
