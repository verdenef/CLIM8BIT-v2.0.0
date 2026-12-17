"""Builds CLIM8BIT-Documentation.pdf from the text below and the real source files.

Run from this folder (needs Google Chrome and Python 3.12 or later):
    uv run --no-project --python 3.12 --with playwright --with pypdfium2 python build_pdf.py
"""
import html
import re
from pathlib import Path

import pypdfium2
from playwright.sync_api import sync_playwright

HERE = Path(__file__).resolve().parent
ROOT = HERE.parents[1]
APP = 'clim8bit-backend/'
OUT = HERE / 'CLIM8BIT-Documentation.pdf'


def src(path, start=None, end=None, extra=0, cls=''):
    """A snippet copied from the repository: from the line containing start to the line containing end."""
    lines = (ROOT / path).read_text(encoding='utf-8').splitlines()
    a = next(i for i, l in enumerate(lines) if start in l) if start else 0
    b = next(i for i in range(a, len(lines)) if end in lines[i]) + extra if end else len(lines) - 1
    part = lines[a:b + 1]
    pad = min(len(l) - len(l.lstrip()) for l in part if l.strip())
    body = html.escape('\n'.join(l[pad:] for l in part))
    return f'<figure class="code {cls}"><figcaption>{path}</figcaption><pre>{body}</pre></figure>'


def term(text, note=''):
    out = [f'<b>{html.escape(l)}</b>' if l.startswith('$') else html.escape(l) for l in text.strip('\n').splitlines()]
    cap = f'<figcaption>{note}</figcaption>' if note else ''
    return f'<figure class="term">{cap}<pre>' + '\n'.join(out) + '</pre></figure>'


def table(head, rows, widths):
    return ('<table>' + ''.join(f'<col style="width:{w}%">' for w in widths)
            + '<thead><tr>' + ''.join(f'<th>{h}</th>' for h in head) + '</tr></thead><tbody>'
            + ''.join('<tr>' + ''.join(f'<td>{c}</td>' for c in r) + '</tr>' for r in rows) + '</tbody></table>')


def bullets(*items):
    return '<ul>' + ''.join(f'<li>{i}</li>' for i in items) + '</ul>'


def img(name, caption, width):
    return (f'<figure class="shot"><img src="screenshots/{name}" alt="{caption}" style="width:{width}%">'
            f'<figcaption>{caption}</figcaption></figure>')


def box(x, y, w, h, title, lines=(), cls='b'):
    t = f'<rect class="{cls}" x="{x}" y="{y}" width="{w}" height="{h}" rx="5"/>'
    t += f'<text class="t" x="{x + w / 2}" y="{y + 20}">{title}</text>'
    for i, l in enumerate(lines):
        t += f'<text x="{x + w / 2}" y="{y + 37 + i * 15}">{l}</text>'
    return t


DEFS = ('<defs><marker id="a" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto">'
        '<path d="M0 0L10 5L0 10z" fill="#33415c"/></marker>'
        '<marker id="h" viewBox="0 0 12 12" refX="11" refY="6" markerWidth="11" markerHeight="11" orient="auto">'
        '<path d="M1 1L11 6L1 11z" fill="#fff" stroke="#33415c"/></marker></defs>')


def line(d, dash=False, head='a'):
    return f'<path class="l{" d" if dash else ""}" d="{d}" marker-end="url(#{head})"/>'


DOCKER = f'''<figure class="dia"><svg viewBox="0 0 700 330">{DEFS}
<rect class="z" x="185" y="12" width="505" height="306" rx="8"/><text class="zt" x="199" y="32">Docker Engine on the host computer</text>
<rect class="n" x="200" y="46" width="475" height="148" rx="8"/><text class="zt" x="214" y="65">Compose network: clim8bit_default</text>
{box(8, 92, 130, 72, 'Web browser', ('localhost:8000',))}
{box(220, 80, 190, 100, 'app container', ('Apache and PHP 8.3', 'Laravel and built React', 'port 80'), 'p')}
{box(495, 80, 165, 100, 'db container', ('MySQL 8.4', 'port 3306', 'not published'), 'p')}
{box(250, 244, 180, 58, 'Volume: app_storage', ('/var/www/html/storage',), 'v')}
{box(495, 244, 165, 58, 'Volume: db_data', ('/var/lib/mysql',), 'v')}
{box(8, 244, 130, 58, 'OpenWeather API', ('internet service',))}
{line('M138 128H218')}<text x="161" y="119" class="s">8000:80</text>
{line('M410 128H493')}<text x="452" y="119" class="s">db:3306</text>
{line('M340 180V242')}{line('M577 180V242')}{line('M235 180V222H73V242')}<text x="120" y="215" class="s">HTTPS</text>
</svg><figcaption>Figure 1. Containers, network, port mapping and volumes.</figcaption></figure>'''

PATTERN = f'''<figure class="dia"><svg viewBox="0 0 700 396">{DEFS}
{box(220, 8, 260, 58, 'FavoriteController', ('validates input, applies the 3-city limit',))}
{box(220, 122, 260, 84, '«interface» FavoriteRepository', ('allFor()    add()', 'rename()    remove()'), 'p')}
{box(10, 276, 230, 58, 'EloquentFavoriteRepository', ('uses the SQL database',), 'v')}
{box(445, 276, 245, 58, 'CloudSyncedFavoriteRepository', ('adds Firestore synchronization',), 'v')}
{box(10, 128, 150, 72, 'AppServiceProvider', ('chooses which class', 'to supply'))}
{line('M350 66V120')}<text x="384" y="98" class="s">depends on</text>
{line('M125 276V240H300V208', True, 'h')}{line('M567 276V240H400V208', True, 'h')}<text x="350" y="244" class="s">implement</text>
{line('M445 305H242')}<text x="344" y="322" class="s">wraps</text>
{line('M160 164H218')}<text x="190" y="156" class="s">binds</text>
{line('M125 334V362')}{line('M567 334V362')}
<text class="t" x="125" y="380">MySQL (Docker) or SQLite</text><text class="t" x="567" y="380">Google Cloud Firestore</text>
</svg><figcaption>Figure 2. The Repository pattern for tracked cities. Users and recent searches have the same structure.</figcaption></figure>'''

REPO = APP + 'app/Repositories/'

BODY = f'''
<h1>System Overview</h1>
<p>CLIM8BIT is a weather website styled like an 8-bit video game. It shows the current weather and a five-day forecast for any city, and the weather also changes how the page behaves: rain and snow fall across the screen, and the cursor slides when it is cold. Its purpose is to make checking the weather enjoyable.</p>
<p>This project follows <strong>Option 1</strong>, containerizing an existing system. CLIM8BIT was first deployed on Vercel with Google Cloud Firestore. For this project it was modified to run in Docker with its own MySQL database.</p>
<h2>Main features</h2>
{table(['Feature', 'What the user can do'], [
    ['Weather', 'Search for a city or use the current location to see conditions and a five-day forecast.'],
    ['Accounts', 'Register, sign in, change the username, email, password or temperature unit, and delete the account.'],
    ['Watchlist', 'Track up to three cities, view their live weather, give them nicknames and remove them.'],
    ['Recent searches', 'Reopen or clear the latest ten searches.'],
    ['Weather effects', 'See animated rain, snow, storms, fog, wind and moon phases, or try each one in Demo Mode.'],
], [22, 78])}
<h2>Changes made for Docker</h2>
{bullets('Database access was moved into repository classes, so the same code can use MySQL in Docker or Firestore on Vercel (Section 6).',
         'Passwords and keys are read from environment variables. None are stored in the source code.',
         'Database tables are created automatically when the application container starts.')}

<h1>Technologies Used</h1>
{table(['Part', 'Technology', 'Role'], [
    ['Frontend', 'React 19, TypeScript, Tailwind CSS 4', 'The page, pop-ups and weather animations'],
    ['Frontend build', 'Vite 7, Node.js 24', 'Compiles the frontend while the image is built'],
    ['Backend', 'PHP 8.3, Laravel 12, Inertia.js 2', 'Accounts, saved data and weather requests'],
    ['Web server', 'Apache 2.4', 'Serves the application inside the container'],
    ['Database', 'MySQL 8.4', 'Stores users, sessions, tracked cities and searches'],
    ['Containers', 'Docker Engine 29.10, Docker Compose 5.8', 'Build, run and connect the two services'],
    ['External service', 'OpenWeather API', 'Supplies the weather data'],
], [20, 42, 38])}

<h1>Containerization and Docker</h1>
<p>Containerization packages an application with everything it needs to run, such as its language runtime, libraries and settings. The result runs the same way on any computer with a compatible container engine. Without Docker, running CLIM8BIT means installing and configuring PHP, Composer, Node.js and a database by hand.</p>
<h2>Containers and virtual machines</h2>
{table(['', 'Containers', 'Virtual machines'], [
    ['Operating system', 'Share the kernel of the host', 'Each runs a complete guest system'],
    ['Start time', 'Usually seconds', 'Often a minute or more'],
    ['Size', 'Megabytes to a few gigabytes', 'Usually many gigabytes'],
    ['Isolation', 'Separate processes, files and networks', 'Stronger, because the kernel is also separate'],
], [22, 39, 39])}
<p>On Windows, Docker Desktop runs Linux containers inside one lightweight virtual machine provided by WSL 2. All containers share that machine's kernel.</p>
<h2>Docker architecture</h2>
{table(['Component', 'Purpose', 'In this project'], [
    ['Docker Engine', 'The complete system that builds and runs containers', 'Installed with Docker Desktop'],
    ['Client', 'Sends commands to the daemon', 'The <code>docker</code> and <code>docker compose</code> commands'],
    ['Daemon', 'Builds images and manages containers, networks and volumes', 'Runs in the background'],
    ['Image', 'A read-only template for containers', '<code>clim8bit-app</code> and <code>mysql:8.4</code>'],
    ['Container', 'A running instance of an image', '<code>clim8bit-app</code> and <code>clim8bit-db</code>'],
    ['Registry', 'Stores and distributes images', 'Docker Hub supplies the PHP, Node.js, Composer and MySQL images'],
], [18, 42, 40])}
<h2>Docker in modern development</h2>
{bullets('<strong>DevOps:</strong> developers and operators use the same image, which reduces differences between their computers.',
         '<strong>CI/CD:</strong> an automated pipeline can build one image, test it, and deploy that exact image.',
         '<strong>Microservices:</strong> each service has its own container and can be updated separately. CLIM8BIT is not a microservice system, but it uses the same idea by separating the application from the database.')}

<h1>Docker Architecture of CLIM8BIT</h1>
{DOCKER}
<ol>
<li>The browser opens <code>localhost:8000</code>. Docker forwards the request to port 80 of the <code>app</code> container.</li>
<li>Laravel handles the request. It reaches MySQL at the host name <code>db</code>, which the Compose network resolves to the database container.</li>
<li>For weather, Laravel calls OpenWeather. The API key stays on the server and is never sent to the browser.</li>
<li>Database files and application storage are kept in volumes, outside the containers.</li>
</ol>
<p>MySQL has no published port, so it cannot be reached through a port on the host computer.</p>

<h1>Docker Implementation</h1>
<h2>Dockerfile</h2>
<p>The Dockerfile uses a <strong>multi-stage build</strong>. Node.js and Composer are needed to build the application but not to run it, so they are left out of the final image.</p>
{table(['Stage', 'Starts from', 'Result'], [
    ['<code>frontend</code>', '<code>node:24-alpine</code>', 'Compiled JavaScript and CSS'],
    ['<code>runtime</code>', '<code>php:8.3-apache</code>', 'Apache and PHP with the MySQL extension'],
    ['<code>packages</code>', '<code>runtime</code>', 'Laravel and its PHP packages'],
    ['Final', '<code>runtime</code>', 'Only the files needed to run the application'],
], [20, 30, 50])}
{src(APP + 'Dockerfile', '# Stage 1', cls='long')}
<p>Dependency lists are copied before the source code. Docker can then reuse the installed packages from its cache when only the code changes. The <code>.dockerignore</code> file keeps <code>.env</code> files, credentials and locally installed packages out of the image.</p>
<h2>Startup script</h2>
<p>The entrypoint runs each time the container starts. It creates an encryption key if none was given, updates the database tables, and then starts Apache.</p>
{src(APP + 'docker/entrypoint.sh', 'if [ -z')}
<h2>Docker Compose</h2>
<p>The <code>compose.yaml</code> file defines both services, their shared network and their volumes.</p>
{src('compose.yaml', 'services:', cls='long')}
<h2>How each requirement is met</h2>
{table(['Requirement', 'Implementation'], [
    ['Port mapping', 'Host port 8000 maps to container port 80. <code>APP_PORT</code> changes the host port.'],
    ['Environment variables', 'Compose reads passwords and API keys from <code>.env</code>, which Git ignores. The repository only has <code>.env.example</code>, with the secret values left empty. Compose stops with a clear message if a required value is missing.'],
    ['Volumes', '<code>db_data</code> keeps the MySQL files. <code>app_storage</code> keeps the generated key and Laravel storage.'],
    ['Start order', 'The application waits until the database health check passes.'],
    ['Health checks', 'The application is checked at <code>/up</code>, and MySQL with <code>mysqladmin ping</code>.'],
], [24, 76])}

<h1>Software Design Pattern Implementation</h1>
<h2>Selected design pattern</h2>
<p>CLIM8BIT implements the <strong>Repository pattern</strong>. Three repositories handle access to users, tracked cities and recent searches.</p>
<h2>Purpose</h2>
<p>The Repository pattern separates data access from application logic. A controller asks a repository to find or save something, without knowing which database is used or how the query works.</p>
<h2>Reason for selection</h2>
<p>CLIM8BIT has to store data in two different ways:</p>
{bullets('<strong>In Docker</strong>, everything is stored in the MySQL container.',
         '<strong>On Vercel</strong>, servers are temporary, so data must also be saved to Firestore.')}
<p>Before this change, controllers contained their own database and Firestore code. The logic was repeated and behaved differently from place to place. A repository gives both storage methods one interface, so the controllers work in either environment without changes.</p>
<h2>Architecture diagram</h2>
{PATTERN}
<h2>Implementation</h2>
{table(['Component', 'Location in <code>app/</code>', 'Responsibility'], [
    ['Interfaces', '<code>Repositories/Contracts</code>', 'List the available operations'],
    ['Database versions', '<code>Repositories/Eloquent</code>', 'Perform them on the SQL database'],
    ['Synced versions', '<code>Repositories/CloudSynced</code>', 'Wrap the database version and add Firestore'],
    ['Service provider', '<code>Providers/AppServiceProvider.php</code>', 'Chooses which version to supply'],
    ['Controllers', '<code>Http/Controllers</code>', 'Use the interfaces'],
], [22, 42, 36])}
<h2>Code implementation</h2>
<h3>Step 1: The interface</h3>
<p>The interface states what can be done with tracked cities. It does not mention MySQL or Firestore.</p>
{src(REPO + 'Contracts/FavoriteRepository.php', 'interface FavoriteRepository')}
<h3>Step 2: The database repository</h3>
<p>This class carries out the operations on the SQL database, and is the version used in Docker.</p>
{src(REPO + 'Eloquent/EloquentFavoriteRepository.php', 'class EloquentFavoriteRepository')}
<h3>Step 3: The synced repository</h3>
<p>This class implements the same interface. It receives the database repository and adds Firestore to each operation. If Firestore rejects a change, the transaction also cancels the local change.</p>
{src(REPO + 'CloudSynced/CloudSyncedFavoriteRepository.php', 'public function __construct', ') {}')}
{src(REPO + 'CloudSynced/CloudSyncedFavoriteRepository.php', 'public function add(', '    }')}
<h3>Step 4: Choosing the repository</h3>
<p>The choice is made in one place. In Docker, <code>FIREBASE_ENABLED</code> is <code>false</code>, so Laravel supplies the database version.</p>
{src(APP + 'app/Providers/AppServiceProvider.php', 'private function bindRepository', ': $app->make($local);', 2)}
<h3>Step 5: Using it in a controller</h3>
<p>Laravel passes the repository to the controller, which handles the rules and leaves storage to the repository.</p>
{src(APP + 'app/Http/Controllers/FavoriteController.php', 'public function __construct', ') {}')}
{src(APP + 'app/Http/Controllers/FavoriteController.php', 'public function store', '201);', 1)}
<h2>The pattern in the running application</h2>
<p>When the user clicks the star, <code>FavoriteController</code> calls <code>add()</code> on the repository, which inserts a row in MySQL. Asking Laravel inside the container which classes it supplies confirms that the database versions are in use:</p>
{term("""UserRepository => App\\Repositories\\Eloquent\\EloquentUserRepository
FavoriteRepository => App\\Repositories\\Eloquent\\EloquentFavoriteRepository
RecentSearchRepository => App\\Repositories\\Eloquent\\EloquentRecentSearchRepository
DB: mysql at db""", 'Output from the app container')}
<p>The automated tests also run the same controllers with the synced versions, using a simulated Firestore.</p>
<h2>Benefits and limitations</h2>
{table(['Benefits', 'Limitations'], [[
    bullets('<strong>Flexibility:</strong> Docker and Vercel use different storage with the same controllers.',
            '<strong>Maintainability:</strong> storage code is in one place instead of being repeated.',
            '<strong>Reusability:</strong> several controllers share the user repository.',
            '<strong>Testing:</strong> each storage method can be tested through the same interface.'),
    bullets('More files: each type of data needs an interface and two classes.',
            'A new operation must be added to all three.',
            'For an application with only one database, the pattern could be unnecessary.',
            'Repositories still return Laravel models, so the code is not fully independent of Laravel.')]], [50, 50])}

<h1>Building and Running the Application</h1>
<p><strong>Requirements:</strong> Docker Desktop, Git and a free OpenWeather API key.</p>
{term("""$ git clone https://github.com/verdenef/CLIM8BIT-v2.0.0.git
$ cd CLIM8BIT-v2.0.0
$ cp .env.example .env""")}
<p>Open <code>.env</code>, set <code>OPENWEATHER_API_KEY_1</code> and choose a <code>DB_PASSWORD</code>. Then build and start both services:</p>
{term("$ docker compose up -d --build")}
<p>Open <code>http://localhost:8000</code>. The database tables are created automatically.</p>

<h1>Container Lifecycle</h1>
<p>The outputs in this section were recorded from the running project on December 17, 2026. Repeated progress lines were removed.</p>
<h2>Image and running containers</h2>
{term("""$ docker images
REPOSITORY     TAG       SIZE
clim8bit-app   latest    783MB
mysql          8.4       1.1GB

$ docker ps
NAMES          IMAGE          STATUS                   PORTS
clim8bit-app   clim8bit-app   Up 3 minutes (healthy)   0.0.0.0:8000->80/tcp, [::]:8000->80/tcp
clim8bit-db    mysql:8.4      Up 3 minutes (healthy)   3306/tcp, 33060/tcp""")}
<h2>Inspecting</h2>
{term("""$ docker inspect clim8bit-app     (selected fields)
Ports:  {"80/tcp":[{"HostIp":"","HostPort":"8000"}]}
Mounts: volume clim8bit_app_storage -> /var/www/html/storage
Health: healthy""")}
<h2>Viewing logs</h2>
{term("""$ docker compose logs app     (shortened)
INFO  Nothing to migrate.
AH00163: Apache/2.4.71 (Debian) PHP/8.3.37 configured -- resuming normal operations
AH00094: Command line: 'apache2 -D FOREGROUND'
"GET /up HTTP/1.1" 200 2188 "-" "curl/8.14.1" """)}
<h2>Stopping and starting</h2>
{term("""$ docker compose stop
$ docker ps -a
NAMES          STATUS
clim8bit-app   Exited (0) 1 second ago
clim8bit-db    Exited (0) Less than a second ago

$ docker compose start
$ docker ps
NAMES          STATUS
clim8bit-app   Up 6 seconds (healthy)
clim8bit-db    Up 11 seconds (healthy)""")}
<h2>Removing and recreating</h2>
{term("""$ docker compose down
 Container clim8bit-app Removed
 Container clim8bit-db Removed
 Network clim8bit_default Removed

$ docker volume ls
DRIVER    VOLUME NAME
local     clim8bit_app_storage
local     clim8bit_db_data

$ docker compose up -d --wait
 Container clim8bit-db Healthy
 Container clim8bit-app Healthy""")}
<p>The containers and network were removed, but the volumes stayed. Adding <code>-v</code> to <code>docker compose down</code> also deletes the volumes and their data.</p>

<h1>Testing Results</h1>
<h2>Application in the browser</h2>
<p>Figures 3 to 5 show the application running from the containers at <code>localhost:8000</code>.</p>
{img('01-intro.png', 'Figure 3. Opening screen.', 60)}
{img('02-signed-in.png', 'Figure 4. Live weather for the current location, signed in as a test user.', 78)}
{img('03-search-and-watchlist.png', 'Figure 5. Search result for Tokyo, the five-day forecast, and a watchlist with two tracked cities.', 86)}
<h2>Docker and design pattern screenshots</h2>
{img('04.png', 'Figure 6. Docker CLI output showing built images, running containers with port mapping, and named volumes.', 90)}
{img('05.png', 'Figure 7. Docker Desktop showing the clim8bit-app and clim8bit-db containers running and healthy.', 90)}
{img('06.png', 'Figure 8. IDE view of the Repository pattern directory structure (app/Repositories/) and AppServiceProvider.php.', 90)}
<h2>Data persistence</h2>
<p>The query below was run in the database container. It returned the same two rows before and after both containers were removed and recreated. This shows that the application writes to MySQL and that the volume keeps the data. The rows match the watchlist in Figure 5.</p>
{term("""+------+--------+---------+---------------------+
| name | city   | country | created_at          |
+------+--------+---------+---------------------+
| demo | Manila | PH      | 2026-12-16 16:05:09 |
| demo | Tokyo  | JP      | 2026-12-16 16:05:09 |
+------+--------+---------+---------------------+""", 'Tracked cities in MySQL (times are in UTC)')}
<h2>Tests on the running containers</h2>
{table(['Test', 'Expected', 'Result'], [
    ['Open the home page', 'Page loads', 'Passed (200)'],
    ['Get weather and forecast for Manila', 'Live data is returned', 'Passed (200)'],
    ['Search for a city that does not exist', '"City not found"', 'Passed (404)'],
    ['Register an account', 'Account is created and signed in', 'Passed (201)'],
    ['Add a tracked city', 'City is saved', 'Passed (201)'],
    ['Send a form without a security token', 'Request is rejected', 'Passed (419)'],
    ['Recreate the containers', 'Session and saved cities remain', 'Passed'],
    ['Delete the account', 'All of its data is deleted', 'Passed (no rows left)'],
    ['Sign in to the deleted account', 'Sign-in is rejected', 'Passed (422)'],
    ['Build and start from a clean copy of the repository', 'Both services become healthy', 'Passed'],
], [46, 32, 22])}
<h2>Automated tests</h2>
<p>The project has 26 automated backend tests covering accounts, tracked cities, weather requests and both repository versions. All 26 pass. They run outside Docker with a temporary in-memory database.</p>
{term("OK (26 tests, 196 assertions)", 'PHPUnit result')}

<h1>Advantages and Limitations of Docker</h1>
{table(['Advantages', 'Limitations'], [[
    bullets('One command starts the application and database.',
            'PHP, Node.js and MySQL do not need to be installed on the host.',
            'Every computer gets the same major versions of PHP, Node.js and MySQL.',
            'Containers can be replaced without losing data.'),
    bullets('Docker Desktop uses considerable memory and disk space. The two images take about 1.9 GB.',
            'The first build needs an internet connection and takes longer.',
            'Volumes are not backups, so the database must be backed up separately.',
            'This setup runs on one computer and uses HTTP. A public deployment would also need HTTPS.')]], [50, 50])}

<h1>Conclusion</h1>
<p>CLIM8BIT now runs as two connected containers that can be built and started with one command. Port mapping makes it available in the browser, environment variables keep secrets out of the repository, and volumes protect the data when containers are replaced. The Repository pattern made this possible without separate versions of the application: the controllers stay the same whether the data is stored in MySQL or Firestore.</p>
'''

CSS = '''
@page{size:A4;margin:21mm 20mm 20mm;@bottom-left{content:"CLIM8BIT: Dockerized Weather Application";font:8pt "Segoe UI",sans-serif;color:#5b6477}@bottom-right{content:counter(page);font:8pt "Segoe UI",sans-serif;color:#5b6477}}
@page:first{@bottom-left{content:""}@bottom-right{content:""}}
*{box-sizing:border-box}
body{font:10.3pt/1.5 "Segoe UI",Arial,sans-serif;color:#1b2233;margin:0}
h1{font-size:17pt;line-height:1.2;color:#17305e;margin:9mm 0 3mm;padding-bottom:1.6mm;border-bottom:1.2pt solid #17305e;break-after:avoid}
h1.brk{break-before:page;margin-top:0}
h2{font-size:12.2pt;margin:6mm 0 1.6mm;color:#17305e;break-after:avoid}
h3{font-size:10.5pt;margin:4.5mm 0 1mm;break-after:avoid}
p{margin:0 0 2.6mm;orphans:3;widows:3}
ul,ol{margin:0 0 3mm;padding-left:5.5mm}
li{margin-bottom:1mm}
a{color:#1d4f9c}
code{font:.9em Consolas,monospace;background:#eef1f6;padding:0 .25em;border-radius:2px}
table{width:100%;border-collapse:collapse;margin:2mm 0 4mm;font-size:9.4pt;line-height:1.4;table-layout:fixed;break-inside:avoid}
th{background:#17305e;color:#fff;text-align:left;font-weight:600}
th code{background:none}
th,td{padding:1.5mm 2.2mm;vertical-align:top;border:.5pt solid #c6cddb;overflow-wrap:break-word}
tr{break-inside:avoid}
td ul{padding-left:4mm;margin:0}
figure{margin:2mm 0 4mm;break-inside:avoid}
figure.long{break-inside:auto}
figcaption{font-size:8.4pt;color:#4a5368}
.code figcaption,.term figcaption{break-after:avoid}
p:has(+ figure:not(.long)){break-after:avoid}
pre{font:8.1pt/1.42 Consolas,monospace;margin:.8mm 0 0;padding:2.4mm 3mm;white-space:pre-wrap;overflow-wrap:anywhere;background:#f5f7fa;border:.5pt solid #c6cddb}
.term pre{background:#161c2b;color:#dfe5f0;border:0}
.term b{color:#8fd0ff;font-weight:600}
.shot{text-align:center}
.shot img{border:.5pt solid #999;display:block;margin:0 auto 1.5mm}
.dia{text-align:center}
.dia svg{width:100%;font:11px "Segoe UI",sans-serif}
svg text{text-anchor:middle;fill:#1b2233}
svg .t{font-weight:600;font-size:12px}
svg .s{font-size:10.5px;fill:#33415c}
svg .zt{text-anchor:start;font-size:11px;fill:#33415c;font-weight:600}
svg .b{fill:#fff;stroke:#33415c}
svg .p{fill:#dfe9fb;stroke:#17305e;stroke-width:1.4}
svg .v{fill:#e6f3ea;stroke:#2d6a45}
svg .z{fill:#f7f8fb;stroke:#aab3c5}
svg .n{fill:#fff;stroke:#7f8ca6;stroke-dasharray:5 3}
svg .l{fill:none;stroke:#33415c;stroke-width:1.3}
svg .d{stroke-dasharray:5 3}
.cover{height:250mm;display:flex;flex-direction:column;break-after:page}
.cover .c{font-size:11pt;color:#4a5368}
.cover .ti{font-size:38pt;font-weight:700;color:#17305e;line-height:1.1;margin:52mm 0 3mm}
.cover .su{font-size:15pt;max-width:140mm;line-height:1.35}
.cover table{margin-top:auto;font-size:10.5pt}
.cover td{border:0;border-top:.5pt solid #c6cddb;padding:2.4mm 0}
.cover td:first-child{color:#4a5368}
.toc{break-after:page}
.toc + h1{margin-top:0}
.toc p{font-size:17pt;font-weight:600;color:#17305e;margin-bottom:4mm}
.toc a{display:flex;color:inherit;text-decoration:none;padding:.9mm 0}
.toc a.s{padding-left:8mm;font-size:9.6pt;color:#3c465c}
.toc i{flex:1;border-bottom:.6pt dotted #8b94a7;margin:0 2mm 1.3mm}
'''

COVER = '''<div class="cover"><div class="c">IT 120: Integrative Programming and Technologies 2<br>Final Project, 1st Semester, 2026-2027</div>
<div class="ti">CLIM8BIT</div>
<div class="su">Containerization and Deployment of a Retro Weather Web Application Using Docker</div>
<table><col style="width:32%">
<tr><td>Prepared by</td><td>Van Renfred Otacan</td></tr>
<tr><td>Project option</td><td>Option 1: Containerize an Existing System</td></tr>
<tr><td>Design pattern</td><td>Repository pattern</td></tr>
<tr><td>GitHub repository</td><td><a href="https://github.com/verdenef/CLIM8BIT-v2.0.0">github.com/verdenef/CLIM8BIT-v2.0.0</a></td></tr>
<tr><td>Date</td><td>December 17, 2026</td></tr></table></div>'''

NEW_PAGE = {6, 8}  # Sections that start on a new page.


def build(pages):
    count, toc = [0, 0], []

    def number(m):
        level, text = int(m[1]), m[2]
        if level == 1:
            count[0] += 1
            count[1] = 0
            label = f'{count[0]}. {text}'
        else:
            count[1] += 1
            label = f'{count[0]}.{count[1]} {text}'
        anchor = f's{count[0]}-{count[1]}'
        if level == 1 or count[0] == 6:
            toc.append((level, label, anchor))
        brk = ' class="brk"' if level == 1 and count[0] in NEW_PAGE else ''
        return f'<h{level} id="{anchor}"{brk}>{label}</h{level}>'

    body = re.sub(r'<h([12])>(.*?)</h\1>', number, BODY)
    contents = ''.join(f'<a class="{"s" if l == 2 else ""}" href="#{i}"><span>{x}</span><i></i><span>{pages.get(x, "")}</span></a>'
                       for l, x, i in toc)
    doc = (f'<!doctype html><html lang="en"><meta charset="utf-8"><title>CLIM8BIT Project Documentation</title>'
           f'<style>{CSS}</style>{COVER}<div class="toc"><p>Contents</p>{contents}</div>{body}</html>')
    return doc, [x for _, x, _ in toc]


if __name__ == '__main__':
    tmp = HERE / '_build.html'
    with sync_playwright() as p:
        browser = p.chromium.launch(channel='chrome')
        page = browser.new_page()
        pages = {}
        for _ in range(2):  # The second pass fills in the page numbers of the contents.
            doc, labels = build(pages)
            tmp.write_text(doc, encoding='utf-8')
            page.goto(tmp.as_uri())
            page.pdf(path=str(OUT), prefer_css_page_size=True, print_background=True, outline=True, tagged=True)
            pdf = pypdfium2.PdfDocument(str(OUT))
            pages = {}
            for i in range(2, len(pdf)):
                text = ' '.join(pdf[i].get_textpage().get_text_range().split())
                for l in labels:
                    if l not in pages and l in text:
                        pages[l] = i + 1
            assert len(pages) == len(labels), set(labels) - set(pages)
            print(len(pdf), 'pages')
            pdf.close()
        browser.close()
    tmp.unlink()
