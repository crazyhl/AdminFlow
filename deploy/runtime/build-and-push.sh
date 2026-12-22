#!/bin/sh
set -eu

usage() {
    printf '%s\n' "Usage: $0 <image> <tag>" >&2
    printf '%s\n' 'Build and push the AdminFlow runtime image for linux/amd64.' >&2
    printf '%s\n' 'Set BUILDER to select a Docker Buildx builder.' >&2
}

if [ "${1:-}" = '--help' ]; then
    usage
    exit 0
fi

if [ "$#" -ne 2 ]; then
    usage
    exit 1
fi

image=$1
tag=$2

if [ -z "$image" ] || [ -z "$tag" ]; then
    usage
    exit 1
fi

case "$image" in
    *[[:space:]]*)
        printf '%s\n' 'Image name must not contain whitespace.' >&2
        exit 1
        ;;
esac

case "$tag" in
    *[[:space:]]*)
        printf '%s\n' 'Image tag must not contain whitespace.' >&2
        exit 1
        ;;
esac

script_dir=$(CDPATH= cd "$(dirname "$0")" && pwd)
repository_root=$(CDPATH= cd "$script_dir/../.." && pwd)
dockerfile="$repository_root/deploy/runtime/Dockerfile"
context="$repository_root/deploy/runtime"

set -- buildx build
if [ -n "${BUILDER:-}" ]; then
    set -- "$@" --builder "$BUILDER"
fi
set -- "$@" \
    --platform linux/amd64 \
    --file "$dockerfile" \
    --tag "$image:$tag" \
    --push \
    "$context"

exec docker "$@"
