# Ontmoet de Oudegracht

Interactieve webapplicatie voor Het Utrechts Archief als WordPress-thema (PHP, CSS, JavaScript).

## Installeren (Docker)
1. Plaats de themamap in `wp-content/themes/` en activeer het thema.
2. Importeer `database.sql` in de database `oudegracht`.
3. Controleer de databasegegevens in `includes/db.php` (standaard uit de omgevingsvariabelen van de container).
4. Zet de film in `assets/video/oudegracht.mp4`.
5. WordPress: Instellingen > Lezen > "Je meest recente berichten", sitetaal Nederlands.
6. Open `http://localhost:8082/`.

## Structuur
- `front-page.php`, `header.php`, `footer.php`, `index.php`, `functions.php`: thema
- `functions.php`: levert de gegevens via admin-ajax (`action=my_project_data`)
- `includes/db.php`: databaseverbinding (mysqli)
- `assets/`: css, js, afbeeldingen, video
- `documents/`: debriefing, planning, offerte, technisch ontwerp
