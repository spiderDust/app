#!/bin/bash

cp bin/git-hooks/* .git/hooks/
chmod +x .git/hooks/pre-commit .git/hooks/pre-push

echo "Git hooks installed."
