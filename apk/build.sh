#!/usr/bin/env bash
# Build de l'APK CharlyChess (WebView natif, sans Gradle)
# Prerequis : Android Studio (JBR + SDK) installe, git bash.
# Usage : bash apk/build.sh
set -e
cd "$(dirname "$0")"

SDK="$HOME/AppData/Local/Android/Sdk"
BT="$SDK/build-tools/36.0.0"
AJ="$SDK/platforms/android-35/android.jar"
JH=$(cygpath -d "/c/Program Files/Android/Android Studio/jbr")
KEYSTORE=keystore/charlychess.keystore
KS_PASS=pass:charlychess-ks-2025
OUT="dist/charlychess-v$(grep -o 'versionName=\"[^\"]*\"' AndroidManifest.xml | cut -d'"' -f2).apk"

rm -rf build
mkdir -p build/classes dist

"$BT/aapt2.exe" compile --dir res -o build/res.zip
"$BT/aapt2.exe" link -o build/base.apk -I "$AJ" --manifest AndroidManifest.xml build/res.zip
"/c/Program Files/Android/Android Studio/jbr/bin/javac.exe" --release 11 -classpath "$AJ" -d build/classes java/com/lrds/charlychess/MainActivity.java
"/c/Program Files/Android/Android Studio/jbr/bin/java.exe" -cp "$BT/lib/d8.jar" com.android.tools.r8.D8 --release --lib "$AJ" --min-api 24 --output build build/classes/com/lrds/charlychess/*.class

cp build/base.apk build/unsigned.apk
/c/Python312/python.exe -c "import zipfile; zipfile.ZipFile('build/unsigned.apk','a',zipfile.ZIP_DEFLATED).write('build/classes.dex','classes.dex')"

"$BT/zipalign.exe" -f 4 build/unsigned.apk build/aligned.apk
JAVA_HOME="$JH" cmd //c "$(cygpath -w "$BT")\\\\apksigner.bat" sign \
  --ks "$(cygpath -w "$PWD")\\\\keystore\\\\charlychess.keystore" \
  --ks-key-alias charlychess --ks-pass "$KS_PASS" --key-pass "$KS_PASS" \
  --out "$(cygpath -w "$PWD")\\\\$OUT" build/aligned.apk

# Copie publiée pour le téléchargement depuis la page Profil (php/download/, déployé par le panel)
mkdir -p ../php/download
cp "$OUT" ../php/download/charlychess.apk

echo "OK : $OUT (+ php/download/charlychess.apk)"
