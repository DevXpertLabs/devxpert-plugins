#!/usr/bin/env bash
# Show what the upstream plugins changed since we last reviewed them, using our names.
#
# usage: bin/upstream-diff.sh [cache-dir]
#
# Clones (or updates) each upstream into the cache directory, outside this repo, lists the commits
# since the last reviewed commit, and writes the diff with the rename map applied to
# <cache-dir>/<upstream>.renamed.diff. It reads only; it never pushes anywhere.
# See docs/memory/UPSTREAM.md.

set -euo pipefail

CACHE="${1:-${TMPDIR:-/tmp}/devxpert-upstream}"
mkdir -p "$CACHE"

# upstream repo | last reviewed commit (update both here and in docs/memory/UPSTREAM.md)
UPSTREAMS=(
	"acrossai-mcp-manager|13f3874"
	"acrossai-abilities-manager|8bb2b9f"
)

# Rename map: upstream spelling -> ours. Longest and most specific first.
rename() {
	sed -E \
		-e 's/AcrossAI_Abilities_Manager/Devxpert_Abilities_Manager/g' \
		-e 's/AcrossAI_MCP_Manager/Devxpert_MCP/g' \
		-e 's/acrossai-abilities-manager/devxpert-abilities-manager/g' \
		-e 's/acrossai-mcp-manager/devxpert-mcp/g' \
		-e 's/ACROSSAI_ABILITIES_MANAGER/DEVXPERT_ABILITIES_MANAGER/g' \
		-e 's/ACROSSAI_MCP_MANAGER/DEVXPERT_MCP/g' \
		-e 's/acrossai_abilities_manager/devxpert_abilities_manager/g' \
		-e 's/acrossai_mcp_manager/devxpert_mcp/g' \
		-e 's/acrossai_mcp/devxpert_mcp/g' \
		-e 's/AcrossAI MCP Manager/Devxpert MCP/g' \
		-e 's/AcrossAI Abilities Manager/Devxpert Abilities Manager/g' \
		-e 's/AcrossAI/Devxpert/g' \
		-e 's/acrossai/devxpert/g'
}

for entry in "${UPSTREAMS[@]}"; do
	repo="${entry%%|*}"
	since="${entry##*|}"
	dir="$CACHE/$repo"

	if [ -d "$dir/.git" ]; then
		git -C "$dir" fetch --quiet origin
		git -C "$dir" reset --quiet --hard origin/HEAD
	else
		git clone --quiet "https://github.com/acrossaico/$repo.git" "$dir"
	fi

	echo "== $repo: commits since $since"
	git -C "$dir" log --format='%h %ad %s' --date=short "$since..HEAD" || true

	out="$CACHE/$repo.renamed.diff"
	git -C "$dir" diff "$since" HEAD -- . ':!tests' ':!changelog.txt' | rename > "$out"
	echo "   diff with our names: $out ($(grep -c '^diff --git' "$out" || true) files)"
	echo
done
