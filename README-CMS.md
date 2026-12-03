# CMS voor Ontmoet de Oudegracht (WordPress)

Plaats deze bestanden in de themamap met dezelfde paden en overschrijf bestaande bestanden.
Nieuw: includes/cms.php, assets/js/admin.js, assets/css/admin.css.
Gewijzigd: functions.php, front-page.php, assets/js/app.js, assets/css/style.css.

Gegevens komen nu uit WordPress zelf. includes/db.php, api/data.php en de database 'oudegracht' zijn niet meer nodig.

## Gebruik in het beheer
- Menu "Oudegracht" > "Plekken": plekken toevoegen en wijzigen.
- Menu "Oudegracht" > "Instellingen": film, logo, teksten, automatisch verder.
- Instellingen > "Voorbeeldplekken importeren": maakt de 8 plekken uit het bronmateriaal aan.

## Melding bij een plek (pop-up)
- Als de film een plek bereikt, staat hij stil en verschijnt een groot venster met tekst en foto's (alleen in dat venster).
- Standaard 10 seconden (Oudegracht > Instellingen > "Seconden dat de film stilstaat bij een plek"). Daarna gaat de film verder.
- "Pauze" zet de teller stil, "Doorgaan" laat hem verdergaan waar hij stopte, "Gelezen" gaat direct verder. Escape sluit het venster ook.
- Knop "Rapport" (rechtsboven): welke teksten zijn getoond, hoe lang (zonder pauzes), hoe lang op pauze en hoe het eindigde. Download als CSV. Het rapport blijft bewaard zolang het tabblad open is.
- Een plek zonder tekst en zonder foto's opent geen venster.
