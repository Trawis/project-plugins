# Security

Keep config, keys, hashes and PHP components outside public/. Hosts must enforce HTTPS, CSRF, rate limits, authorization, setup locking and one-time admin bootstrap. Never download executable code during installation. No private API caching. Web Push accepts only trusted server-configured service hosts; restrict egress. Report vulnerabilities privately to the repository owner.
