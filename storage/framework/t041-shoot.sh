#!/usr/bin/env bash
# T041: screenshot every page listed in the given file at 1440 and 390; print only warnings.
cd /home/reidgear/projects/.worktrees/nic-quiz/m3-student-pages || exit 1
while read -r file; do
    page=$(basename "$file" .html)
    for width in 1440 390; do
        html-shot "$file" "docs/ui/pages/$page-$width.png" "$width" 2>&1 | grep -v '^saved' | sed "s|^|$page@$width: |"
    done
done < "${1:-storage/framework/t041-pages.txt}"
echo DONE
