import type { MetadataRoute } from "next";
import { siteUrl } from "@/lib/site-links";

export default function sitemap(): MetadataRoute.Sitemap {
  return [
    { url: `${siteUrl}/`, changeFrequency: "weekly", priority: 1 },
    { url: `${siteUrl}/termos`, changeFrequency: "yearly", priority: 0.3 },
    { url: `${siteUrl}/privacidade`, changeFrequency: "yearly", priority: 0.3 },
  ];
}
