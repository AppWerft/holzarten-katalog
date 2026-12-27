 export function getYouTubeId(url) {
    try {
      const parsed = new URL(url);
      const host = parsed.hostname.toLowerCase().replace(/^www\./, "");

      let id = "";

      if (host === "youtu.be") {
        id = parsed.pathname.split("/")[1];
      } else if (
        ["youtube.com", "m.youtube.com", "youtube-nocookie.com"].includes(host)
      ) {
        if (parsed.pathname === "/watch") {
          id = parsed.searchParams.get("v");
        } else {
          const match = parsed.pathname.match(
            /^\/(?:embed|shorts|live|v)\/([^/?]+)/,
          );

          id = match ? match[1] : "";
        }
      }

      return /^[a-zA-Z0-9_-]{11}$/.test(id) ? id : null;
    } catch (error) {
      return null;
    }
  }

  export function getEmbedUrl(value, url) {
    try {
      const parsed = new URL(url);

      if (value === "rumble") {
        const host = parsed.hostname.toLowerCase().replace(/^www\./, "");

        if (host !== "rumble.com") return null;

        // Nur offizielle Rumble-Embed-URLs akzeptieren
        const match = parsed.pathname.match(/^\/embed\/([a-zA-Z0-9]+)\/?$/);

        if (!match) return null;

        return {
          type: "iframe",
          url: parsed.origin + parsed.pathname + parsed.search,
        };
      }

      if (value === "youtube") {
        const id = getYouTubeId(url);

        return id
          ? {
              type: "iframe",
              url: "https://www.youtube-nocookie.com/embed/" + id,
            }
          : null;
      }

      if (value === "odysee") {
        const host = parsed.hostname.toLowerCase().replace(/^www\./, "");

        if (host !== "odysee.com") return null;

        let path = decodeURIComponent(parsed.pathname).replace(
          /^\/+|\/+$/g,
          "",
        );

        if (path.startsWith("$/embed/")) {
          return {
            type: "iframe",
            url: "https://odysee.com/" + path,
          };
        }

        if (!path || (path.startsWith("@") && !path.includes("/"))) {
          return null;
        }

        if (!/:[a-zA-Z0-9]+$/.test(path)) {
          return null;
        }

        return {
          type: "iframe",
          url: "https://odysee.com/$/embed/" + path,
        };
      }
    } catch (error) {
      return null;
    }

    return null;
  }
  
  export async function getVideoDimensions(source) {
    const video = document.createElement("video");

    try {
      video.preload = "metadata";

      const url = source instanceof File ? URL.createObjectURL(source) : source;

      if (source instanceof File) {
        video.src = url;
      } else {
        video.src = source;
      }

      const dimensions = await new Promise((resolve, reject) => {
        video.onloadedmetadata = () =>
          resolve({
            width: video.videoWidth,
            height: video.videoHeight,
          });

        video.onerror = () =>
          reject(new Error("Videometadaten konnten nicht gelesen werden"));
      });

      return {
        ...dimensions,
        ratio: dimensions.width / dimensions.height,
      };
    } finally {
      if (source instanceof File && video.src) {
        URL.revokeObjectURL(video.src);
      }

      video.remove();
    }
  }