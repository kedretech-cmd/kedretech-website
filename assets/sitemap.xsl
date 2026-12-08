<?xml version="1.0" encoding="UTF-8"?>
<!-- Makes /sitemap.xml readable in a browser. Search engines ignore this file. -->
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
  xmlns:s="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
  <xsl:output method="html" encoding="UTF-8" indent="yes"/>
  <xsl:template match="/">
    <html lang="en">
      <head>
        <meta name="viewport" content="width=device-width, initial-scale=1"/>
        <meta name="robots" content="noindex"/>
        <title>XML Sitemap</title>
        <style>
          body{font-family:system-ui,-apple-system,"Segoe UI",sans-serif;color:#0F2733;background:#F1F6F8;margin:0;padding:24px 16px;line-height:1.5}
          main{max-width:980px;margin:0 auto;background:#fff;border:1px solid #D6E2E8;border-radius:14px;padding:24px}
          h1{font-size:1.5rem;margin:0 0 6px} p{color:#3D5563;margin:0 0 18px}
          table{width:100%;border-collapse:collapse;font-size:.92rem} th,td{text-align:left;padding:10px 8px;border-bottom:1px solid #E4ECF0;vertical-align:top}
          th{font-size:.78rem;color:#5B7080} a{color:#16789A;word-break:break-all} td.n{white-space:nowrap;color:#5B7080}
        </style>
      </head>
      <body><main>
        <h1>XML Sitemap</h1>
        <p>This file tells Google and Bing which pages exist on this website. It lists <strong><xsl:value-of select="count(s:urlset/s:url)"/></strong> pages
        and <strong><xsl:value-of select="count(s:urlset/s:url/image:image)"/></strong> images, and updates itself whenever content changes.</p>
        <table>
          <thead><tr><th>Page</th><th>Images</th><th>Last updated</th></tr></thead>
          <tbody>
            <xsl:for-each select="s:urlset/s:url">
              <tr>
                <td><a href="{s:loc}"><xsl:value-of select="s:loc"/></a></td>
                <td class="n"><xsl:value-of select="count(image:image)"/></td>
                <td class="n"><xsl:value-of select="substring(s:lastmod, 1, 10)"/></td>
              </tr>
            </xsl:for-each>
          </tbody>
        </table>
      </main></body>
    </html>
  </xsl:template>
</xsl:stylesheet>
