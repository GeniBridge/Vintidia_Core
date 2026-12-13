FROM python:3.11-slim
RUN apt-get update -qq && apt-get install -y -qq libxrender1 libxi6 libxkbcommon0 libxxf86vm1 libxfixes3 libgl1 libegl1 libsm6 libgomp1 libx11-6 >/dev/null && pip install -q --no-cache-dir "bpy==4.2.0" --extra-index-url https://download.blender.org/pypi/ svgpathtools
