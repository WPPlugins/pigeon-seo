<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="2.0"
    xmlns:xsl="http://www.w3.org/1999/XSL/Transform"
    xmlns:sitemap="http://www.sitemaps.org/schemas/sitemap/0.9"
    xmlns:image="http://www.google.com/schemas/sitemap-image/1.1"
    xmlns:video="http://www.google.com/schemas/sitemap-video/1.1"
    xmlns:xhtml="http://www.w3.org/1999/xhtml">

  <xsl:output method="html" encoding="UTF-8" indent="yes" />

  <xsl:template match="/">
    <html>
      <head>
        <title>XML Sitemap - Pigeon SEO</title>
        <meta charset="UTF-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1.0" />
        <style>
          * {
            box-sizing: border-box;
          }
          body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: #f0f0f1;
            margin: 0;
            padding: 20px;
            color: #1d2327;
          }
          .container {
            max-width: 1200px;
            margin: 0 auto;
          }
          .header {
            background: #fff;
            border-radius: 8px;
            padding: 24px;
            margin-bottom: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
          }
          .header h1 {
            margin: 0 0 8px 0;
            font-size: 24px;
            color: #1d2327;
          }
          .header p {
            margin: 0;
            color: #646970;
            font-size: 14px;
          }
          .stats {
            display: flex;
            gap: 16px;
            margin-top: 16px;
          }
          .stat {
            background: #f6f7f7;
            padding: 12px 20px;
            border-radius: 6px;
            font-size: 14px;
          }
          .stat strong {
            display: block;
            font-size: 20px;
            color: #2271b1;
            margin-bottom: 4px;
          }
          table {
            width: 100%;
            background: #fff;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
            border-collapse: collapse;
            margin-bottom: 20px;
          }
          thead {
            background: #f6f7f7;
          }
          th, td {
            padding: 16px;
            text-align: left;
            border-bottom: 1px solid #c3c4c7;
          }
          th {
            font-weight: 600;
            color: #1d2327;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
          }
          td {
            font-size: 14px;
          }
          tr:last-child td {
            border-bottom: none;
          }
          a {
            color: #2271b1;
            text-decoration: none;
          }
          a:hover {
            text-decoration: underline;
          }
          .url {
            font-family: 'Monaco', 'Menlo', monospace;
            font-size: 13px;
            max-width: 500px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
          }
          .priority {
            display: inline-flex;
            align-items: center;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
          }
          .priority-high {
            background: #edfaef;
            color: #0a7b16;
          }
          .priority-medium {
            background: #fcf9e8;
            color: #946e00;
          }
          .priority-low {
            background: #f0f0f1;
            color: #646970;
          }
          .date {
            color: #646970;
            font-size: 13px;
          }
          .badge {
            display: inline-flex;
            align-items: center;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            background: #2271b1;
            color: #fff;
            text-transform: uppercase;
          }
          @media (max-width: 768px) {
            .stats {
              flex-direction: column;
            }
            th, td {
              padding: 12px;
            }
            .url {
              max-width: 200px;
            }
          }
        </style>
      </head>
      <body>
        <div class="container">
          <xsl:apply-templates />
        </div>
      </body>
    </html>
  </xsl:template>

  <!-- Sitemap Index Template -->
  <xsl:template match="sitemap:sitemapindex">
    <div class="header">
      <h1>📑 XML Sitemap Index</h1>
      <p>This is the sitemap index for your website. It contains links to all individual sitemaps.</p>
      <div class="stats">
        <div class="stat">
          <strong><xsl:value-of select="count(sitemap:sitemap)" /></strong>
          Sitemaps
        </div>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th>Sitemap</th>
          <th>Last Modified</th>
        </tr>
      </thead>
      <tbody>
        <xsl:for-each select="sitemap:sitemap">
          <tr>
            <td>
              <div class="url">
                <a href="{sitemap:loc}"><xsl:value-of select="sitemap:loc" /></a>
              </div>
            </td>
            <td class="date">
              <xsl:value-of select="sitemap:lastmod" />
            </td>
          </tr>
        </xsl:for-each>
      </tbody>
    </table>
  </xsl:template>

  <!-- URL Set Template -->
  <xsl:template match="sitemap:urlset">
    <div class="header">
      <h1>🔗 XML Sitemap</h1>
      <p>This sitemap contains URLs for search engines to crawl and index.</p>
      <div class="stats">
        <div class="stat">
          <strong><xsl:value-of select="count(sitemap:url)" /></strong>
          URLs
        </div>
      </div>
    </div>

    <table>
      <thead>
        <tr>
          <th>URL</th>
          <th>Priority</th>
          <th>Change Frequency</th>
          <th>Last Modified</th>
        </tr>
      </thead>
      <tbody>
        <xsl:for-each select="sitemap:url">
          <tr>
            <td>
              <div class="url">
                <a href="{sitemap:loc}" target="_blank"><xsl:value-of select="sitemap:loc" /></a>
              </div>
            </td>
            <td>
              <xsl:choose>
                <xsl:when test="sitemap:priority >= 0.7">
                  <span class="priority priority-high"><xsl:value-of select="sitemap:priority" /></span>
                </xsl:when>
                <xsl:when test="sitemap:priority >= 0.5">
                  <span class="priority priority-medium"><xsl:value-of select="sitemap:priority" /></span>
                </xsl:when>
                <xsl:otherwise>
                  <span class="priority priority-low"><xsl:value-of select="sitemap:priority" /></span>
                </xsl:otherwise>
              </xsl:choose>
            </td>
            <td>
              <span class="badge"><xsl:value-of select="sitemap:changefreq" /></span>
            </td>
            <td class="date">
              <xsl:value-of select="sitemap:lastmod" />
            </td>
          </tr>
        </xsl:for-each>
      </tbody>
    </table>
  </xsl:template>

</xsl:stylesheet>