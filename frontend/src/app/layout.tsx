import type { Metadata } from "next";
import { Inter } from "next/font/google";
import { Providers } from "@/shared/providers";
import "./globals.css";

const inter = Inter({ variable: "--font-sans", subsets: ["latin"] });

export const metadata: Metadata = {
  title: { default: "SobaCare — Marcação de consultas", template: "%s · SobaCare" },
  description: "Encontre médicos e instituições de saúde em Angola e marque consultas online.",
};

export default function RootLayout({ children }: LayoutProps<"/">) {
  return (
    <html lang="pt-AO" className={`${inter.variable} h-full antialiased`}>
      <body className="min-h-full">
        <Providers>{children}</Providers>
      </body>
    </html>
  );
}
