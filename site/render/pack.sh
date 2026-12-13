#!/bin/bash
# renders -> site images
O=$(dirname $0)/r3d/out; D=/srv/vintidia/site/assets/3d
q(){ cwebp -quiet -q ${4:-88} -alpha_q 95 -m 6 -resize $3 0 "$O/$1.png" -o "$D/$2.webp"; }
for n in hero:2000 membership:1200 dev:1200 steps:1400 hub:1200 restaurant:1200 shop:1200 clinic:1200 academy:1200 agency:1200 estate:1200; do f=${n%:*}; [ -f $O/$f.png ] && q $f $f ${n#*:}; done
[ -f $O/hero.png ] && q hero hero-s 780
for p in $O/p-*.png; do b=$(basename $p .png); q $b $b 480; convert "$p" -gravity center -crop 68%x68%+0+4 +repage -channel A -level 60%,100% +channel "$O/_s.png" 2>/dev/null; cwebp -quiet -q 90 -resize 112 0 "$O/_s.png" -o "$D/$b-s.webp"; done
ls $D | wc -l; du -sh $D
