# Git Push Instructions

Due to permission restrictions, please run these commands manually in your terminal:

## Step-by-Step Commands:

```bash
# 1. Navigate to project directory
cd c:\xampp\htdocs\car-service-agent

# 2. Remove any lock files if they exist
rm -rf .git/config.lock  # or on Windows: del .git\config.lock

# 3. Initialize git repository
git init

# 4. Add README.md
git add README.md

# 5. First commit
git commit -m "first commit"

# 6. Rename branch to main
git branch -M main

# 7. Add remote repository
git remote add origin https://github.com/Sarangopal/globosoft.git

# 8. Add all files (make sure .env is in .gitignore)
git add .

# 9. Commit all files
git commit -m "Add car service agent application with Filament admin panel"

# 10. Push to GitHub (you'll need to authenticate)
git push -u origin main
```

## Important Notes:

1. **Authentication**: When you run `git push`, GitHub will ask for authentication. You can:
   - Use a Personal Access Token (recommended)
   - Or use GitHub CLI: `gh auth login`

2. **Make sure .env is ignored**: Check that `.env` is in `.gitignore` (it should be already)

3. **If remote already exists**: If you get "remote origin already exists" error, run:
   ```bash
   git remote remove origin
   git remote add origin https://github.com/Sarangopal/globosoft.git
   ```

4. **If push fails**: Make sure the repository exists on GitHub and you have write access.

## Quick Copy-Paste Version:

```bash
cd c:\xampp\htdocs\car-service-agent
git init
git add README.md
git commit -m "first commit"
git branch -M main
git remote add origin https://github.com/Sarangopal/globosoft.git
git add .
git commit -m "Add car service agent application with Filament admin panel"
git push -u origin main
```
