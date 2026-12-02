# Nettikirjasto

Kirjat, määrät, kansikuvat ja kuvaukset luetaan `src/Nettikirjasto_Tietokanta.sql/Kirjat.sql`-tiedoston `Kirjat`-taulusta. Tyhjä MySQL-tietokanta alustaa taulun automaattisesti Docker Compose -käynnistyksessä. Jo alustetussa tietokantavolyymissa alustus-SQL ei käynnisty uudelleen.

Admin-paneeliin kirjaudutaan kirjautumissivulta tunnuksilla `admin`, `admin@gmail.com` ja `admin1`. Docker Composen `ADMIN_USERNAME`, `ADMIN_EMAIL` ja `ADMIN_PASSWORD` -ympäristömuuttujilla tunnukset voi vaihtaa; vaihda oletussalasana ennen julkiseen käyttöön ottamista. Admin-paneelista hallitaan kirjoja, varauksia ja käyttäjiä.