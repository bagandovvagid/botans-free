# The site itself: included inside the main server block in both modes.

root /var/www/html;
index index.php;
client_max_body_size 34m;
server_tokens off;
absolute_redirect off;

gzip on;
gzip_comp_level 5;
gzip_min_length 512;
gzip_vary on;
gzip_types text/css application/javascript application/json image/svg+xml text/xml application/xml text/plain;

# ---- Never served ---------------------------------------------------
location = /xmlrpc.php { deny all; }
location ~ /\.(?!well-known) { deny all; }
location ~* ^/(wp-config\.php|readme\.html|license\.txt|wp-content/debug\.log)$ { deny all; }
location ^~ /wp-content/bf-backups/ { deny all; }
location ~* ^/wp-content/uploads/.*\.(php|phtml|phar)$ { deny all; }

# ---- Static files: long cache -------------------------------------
location ~* \.(css|js|mjs|png|jpe?g|gif|webp|avif|svg|ico|woff2?|ttf)$ {
    expires 30d;
    add_header Cache-Control "public, immutable";
    access_log off;
    try_files $uri =404;
}

# ---- Brute-force protection ---------------------------------------
location = /wp-login.php {
    limit_req zone=login burst=4 nodelay;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_param HTTPS on;
    fastcgi_pass php;
}

location ~ ^/wp-json/botansfree/v1/(leads|payments)$ {
    limit_req zone=forms burst=5 nodelay;
    try_files $uri /index.php?$args;
}

location / {
    try_files $uri $uri/ /index.php?$args;
}

# ---- PHP with a page cache for visitors ---------------------------
location ~ \.php$ {
    try_files $uri =404;
    include fastcgi_params;
    fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    fastcgi_param HTTPS on;
    fastcgi_pass php;
    fastcgi_read_timeout 120s;

    set $skip $bf_skip_cache;
    if ($request_method !~ ^(GET|HEAD)$) { set $skip 1; }
    if ($query_string != "") { set $skip 1; }
    if ($request_uri ~* "^/(wp-admin|wp-login|wp-json|payment)") { set $skip 1; }

    fastcgi_cache WP;
    fastcgi_cache_key "$scheme$request_method$host$request_uri";
    fastcgi_cache_valid 200 301 10m;
    fastcgi_cache_use_stale error timeout updating http_500 http_503;
    fastcgi_cache_lock on;
    fastcgi_cache_bypass $skip;
    fastcgi_no_cache $skip;
    add_header X-Cache $upstream_cache_status always;
}
