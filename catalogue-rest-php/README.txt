CATALOGUE REST - World Explorer (PHP + PostgreSQL, port 8002)

BEFORE FIRST START
1. PostgreSQL must be installed and running (user: postgres).
2. XAMPP PHP must be at D:\xamp\php\php.exe
   (if not, open start.bat and change the PHP_EXE line, and the extension_dir line in php.ini).

START
1. Unzip this folder anywhere (e.g. Desktop).
2. Double-click start.bat
3. Type your PostgreSQL password when asked.
4. Open http://localhost:8002/countries

The database "catalogue" is created if psql is found; tables and sample data are created automatically.
If the database was not created, open SQL Shell (psql) and run:  CREATE DATABASE catalogue;

ENDPOINTS
GET/POST   /countries            GET/PUT/DELETE /countries/{code}   GET /countries/{code}/places
GET/POST   /places               GET/PUT/DELETE /places/{id}
GET/POST   /places/{id}/comments /places/{id}/photos    POST /places/{id}/visit
GET/POST   /favorites            DELETE /favorites/{code}
GET/POST/DELETE /history         DELETE /history/{id}
GET        /autocomplete?q=fr

TESTS (browser or curl)
http://localhost:8002/countries/TN
http://localhost:8002/countries/TN/places
http://localhost:8002/places/3
http://localhost:8002/autocomplete?q=fr
