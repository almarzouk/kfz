# Encrypted environment secrets (sops)

Server-side `/etc/werkstattos/production.env` is the runtime source of truth.

For team sharing, encrypt copies here:

```bash
# one-time
brew install sops age
age-keygen -o ~/.config/sops/age/keys.txt

# encrypt
cp ../docker/production/env.production.example staging.env
sops --encrypt --age <public-key> staging.env > staging.env.enc.yaml
```

Never commit plaintext production passwords. CI uses GitHub Environment secrets + SSH keys (`STAGING_SSH_*`, `PRODUCTION_SSH_*`).

Required GitHub secrets/vars:

| Name | Purpose |
|------|---------|
| `STAGING_SSH_HOST` | Staging VPS |
| `STAGING_SSH_USER` | Deploy user |
| `STAGING_SSH_KEY` | Private key |
| `PRODUCTION_SSH_*` | Production VPS |
| `vars.API_HOST` | Build-time API URL for Next.js |
