# http-level settings used by both modes (own HTTPS / behind another nginx).

fastcgi_cache_path /var/cache/nginx/wp levels=1:2 keys_zone=WP:32m inactive=60m max_size=512m;
limit_req_zone $binary_remote_addr zone=login:10m rate=6r/m;
limit_req_zone $binary_remote_addr zone=forms:10m rate=10r/m;

map $http_cookie $bf_skip_cache {
    default 0;
    ~*wordpress_logged_in_ 1;
    ~*wp-postpass_ 1;
    ~*comment_author_ 1;
}

upstream php {
    server wordpress:9000;
}
