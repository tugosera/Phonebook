<?xml version="1.0" encoding="UTF-8"?>
<xsl:stylesheet version="1.0" xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
    <xsl:output method="xml" indent="yes"/>

    <xsl:template match="/">
        <flat_phonebook>
            <xsl:for-each select="phonebook/category/contact">
                <entry>
                    <xsl:attribute name="cat"><xsl:value-of select="../@name"/></xsl:attribute>
                    <name><xsl:value-of select="firstname"/>&#160;<xsl:value-of select="lastname"/></name>
                    <contact_info>
                        <email><xsl:value-of select="email"/></email>
                        <tel><xsl:value-of select="phone"/></tel>
                    </contact_info>
                </entry>
            </xsl:for-each>
        </flat_phonebook>
    </xsl:template>

</xsl:stylesheet>
