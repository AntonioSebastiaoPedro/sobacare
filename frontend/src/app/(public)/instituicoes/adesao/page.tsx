import type { Metadata } from "next";
import { AdesaoPage } from "@/modules/instituicoes/pages/adesao-page";

export const metadata: Metadata = { title: "Adesão de instituição" };

export default function Page() {
  return <AdesaoPage />;
}
