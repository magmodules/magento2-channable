# Feed Paginering: products_limit vs products_output

## Probleem

De `products_output` in de feed response kan lager zijn dan `products_limit`, ook op pagina's die niet de laatste zijn.

Bijvoorbeeld: de limit staat op 500, u bent op pagina 10 van 15, maar de output bevat slechts 205 producten. Dit is verwacht gedrag — hieronder leest u waarom.

## Hoe Het Werkt

De feed wordt in twee stappen gegenereerd.

### Stap 1: Database Query (products_limit)

De product collectie wordt opgebouwd met SQL-filters (status, type, categorie, etc.) en gepagineerd op database-niveau:

```php
$productCollection->setPage($page, $limit);  // bijv. pagina 10, limit 500
```

De waarden `products_total` en `products_pages` zijn gebaseerd op deze SQL-collectie — het totale aantal producten dat aan de query voldoet.

### Stap 2: Nabewerking (products_output)

Na het laden wordt elk product individueel gevalideerd in PHP. Producten die niet door de validatie komen, worden uitgesloten van de output. Twee filters veroorzaken het grootste deel van het verschil:

| Filter | Wanneer | Voorbeeld |
|--------|---------|-----------|
| **NVI zonder parent** | Simple product met zichtbaarheid "Niet afzonderlijk zichtbaar" dat niet gekoppeld is aan een configurable, grouped of bundle product | Orphan child product dat niet zelfstandig hoort te verschijnen |
| **Parent niet op voorraad** | Child product waarvan de parent niet op voorraad is (alleen wanneer de voorraadfilter is ingeschakeld) | Configurable is uitverkocht, dus de children worden overgeslagen |

Deze checks kunnen niet in SQL draaien omdat ze afhankelijk zijn van ouder-kind relaties die pas na het laden van de collectie worden bepaald.

### Visueel

```
SQL Collectie (pagina 10)
┌──────────────────────────────┐
│ 500 producten geladen        │
│                              │
│  ┌── PHP validatie ────────┐ │
│  │ -120 NVI zonder parent   │ │
│  │  -45 parent niet op vrd. │ │
│  │  -30 overig              │ │
│  └──────────────────────────┘ │
│                              │
│ = 205 producten in output    │
└──────────────────────────────┘
```

## Waarom Verschilt Dit Per Pagina?

De verdeling van NVI-orphans en uitverkochte parents over de collectie is niet uniform. Pagina 10 kan toevallig veel simple producten bevatten die gekoppeld zijn aan uitverkochte configurables, terwijl pagina 5 nauwelijks filtering heeft en bijna 500 producten teruggeeft.

## Is Dit een Bug?

Nee. De `products_limit` is de **page size van de database query**, niet een garantie voor het aantal producten in de output. Consumers zoals Channable dienen `products_output` te gebruiken als het werkelijke aantal en `next_page` om te bepalen of er meer pagina's beschikbaar zijn.

## Wat Te Gebruiken

Gebruik bij het consumeren van de feed `products_output` als het werkelijke aantal producten op de huidige pagina. Gebruik `next_page` om te bepalen of er meer pagina's op te halen zijn. Vertrouw niet op `products_limit` als gegarandeerd aantal producten in de output — dit bepaalt de database page size, niet het uiteindelijke aantal teruggegeven producten.

---

## Meer Hulp Nodig?

**Documentatie:**
- [Alle Help Artikelen](https://www.magmodules.nl/help/magento2-channable.html) - Compleet documentatie overzicht

**Support:**
- [Contact Opnemen](https://www.magmodules.nl/support/) - Hulp van ons team
